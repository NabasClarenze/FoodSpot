<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StakeholderAccountsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = DB::table('admins')
                ->where('email', 'admin@gmail.com')
                ->first(['password_hash']);

            if (! $admin) {
                throw new RuntimeException('Create the admin account before seeding stakeholder accounts.');
            }

            $accounts = [
                ['customer@foodspot.test', 'FoodSpot Customer', 'customer'],
                ['community@foodspot.test', 'FoodSpot Community', 'community'],
                ['development@foodspot.test', 'FoodSpot Development', 'development'],
                ['adviser@foodspot.test', 'FoodSpot Adviser', 'adviser'],
            ];

            foreach ($accounts as [$email, $name, $role]) {
                if (DB::table('admins')->where('email', $email)->exists()
                    || DB::table('vendors')->where('email', $email)->exists()
                    || DB::table('user_accounts')->where('email', $email)->exists()) {
                    throw new RuntimeException("A FoodSpot account already uses {$email}.");
                }

                DB::table('user_accounts')->insert([
                    'email' => $email,
                    'password_hash' => $admin->password_hash,
                    'display_name' => $name,
                    'role' => $role,
                ]);
            }

            $vendorEmail = 'vendor@foodspot.test';
            if (DB::table('admins')->where('email', $vendorEmail)->exists()
                || DB::table('vendors')->where('email', $vendorEmail)->exists()
                || DB::table('user_accounts')->where('email', $vendorEmail)->exists()) {
                throw new RuntimeException("A FoodSpot account already uses {$vendorEmail}.");
            }

            DB::table('vendors')->insert([
                'email' => $vendorEmail,
                'password_hash' => $admin->password_hash,
                'business_name' => 'FoodSpot Demo Vendor',
                'category' => 'Filipino',
                'location' => 'Cebu City',
                'description' => 'Demo vendor account for FoodSpot stakeholders.',
                'status' => 'pending',
            ]);
        });
    }
}
