<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AccountAccessService
{
    public function denialMessage(string $type, int $id): ?string
    {
        $table = $type === 'vendor' ? 'vendors' : 'user_accounts';
        $account = DB::table($table)->where('id', $id)
            ->first(['id', 'account_status', 'account_status_reason', 'suspended_from', 'suspended_until', 'deleted_at']);

        if (! $account || $account->deleted_at !== null) {
            return 'This account has been archived and cannot sign in.';
        }

        if ($account->account_status === 'suspended') {
            if ($account->suspended_from !== null && now()->lessThan($account->suspended_from)) {
                return null;
            }
            if ($account->suspended_until !== null && now()->greaterThanOrEqualTo($account->suspended_until)) {
                $this->restoreExpiredSuspension($type, $id);
                $account->account_status = 'active';
                $account->account_status_reason = null;
            }
        }

        if ($account->account_status !== 'active') {
            $reason = $account->account_status_reason;

            return 'Your sign-in is blocked because this account is '.str_replace('_', ' ', $account->account_status)
                .($reason ? ': '.$reason : '.');
        }

        return null;
    }

    public function restoreExpiredSuspensions(): void
    {
        foreach (['user' => 'user_accounts', 'vendor' => 'vendors'] as $type => $table) {
            $ids = DB::table($table)->where('account_status', 'suspended')
                ->whereNotNull('suspended_until')->where('suspended_until', '<=', now())
                ->pluck('id');

            foreach ($ids as $id) {
                $this->restoreExpiredSuspension($type, (int) $id);
            }
        }
    }

    private function restoreExpiredSuspension(string $type, int $id): void
    {
        $table = $type === 'vendor' ? 'vendors' : 'user_accounts';

        DB::transaction(function () use ($table, $type, $id): void {
            $account = DB::table($table)->where('id', $id)
                ->where('account_status', 'suspended')
                ->whereNotNull('suspended_until')
                ->where('suspended_until', '<=', now())
                ->lockForUpdate()
                ->first(['id', 'account_status_reason']);

            if (! $account) {
                return;
            }

            DB::table($table)->where('id', $id)->update([
                'account_status' => 'active',
                'account_status_reason' => null,
                'suspended_from' => null,
                'suspended_until' => null,
            ]);

            DB::table('activities')->insert([
                'actor_type' => 'system',
                'actor_name' => 'FoodSpot system',
                'action' => 'account.suspension_expired',
                'description' => 'A temporary account suspension expired.',
                'subject_type' => $type,
                'subject_id' => $id,
                'metadata' => json_encode([
                    'previous_status' => 'suspended',
                    'new_status' => 'active',
                    'reason' => $account->account_status_reason,
                ]),
                'created_at' => now(),
            ]);
            DB::table('account_notifications')->insert([
                'recipient_type' => $type,
                'recipient_id' => $id,
                'title' => 'Account suspension ended',
                'message' => 'Your temporary suspension has ended. Your account is active again.',
                'created_at' => now(),
            ]);
        });
    }
}
