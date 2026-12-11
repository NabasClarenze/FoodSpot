<?php

namespace App\Http\Middleware;

use Closure;
use App\Services\AccountAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureFoodSpotRole
{
    private const USER_ROLES = ['customer', 'community', 'development', 'adviser'];

    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $role = $this->sessionRole($request);

        if ($role !== null && in_array($role, $allowedRoles, true)) {
            if ($role === 'admin'
                && ! DB::table('admins')->where('id', (int) $request->session()->get('admin_id'))->exists()) {
                $request->session()->forget(['admin_id', 'admin_email', 'csrf_token']);

                return redirect()->route('user');
            }
            $type = $role === 'vendor' ? 'vendor' : (in_array($role, self::USER_ROLES, true) ? 'user' : null);
            $id = (int) $request->session()->get($type === 'vendor' ? 'vendor_id' : 'user_id', 0);
            $reason = $type === null ? null : app(AccountAccessService::class)->denialMessage($type, $id);
            if ($reason !== null) {
                $request->session()->forget(['vendor_id', 'vendor_email', 'user_id', 'user_role', 'csrf_token']);

                if ($request->expectsJson()) {
                    return response()->json(['error' => $reason], 401)
                        ->header('Cache-Control', 'no-store');
                }

                return redirect()->route('user')->with('account-access-message', $reason);
            }

            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => $role === null
                    ? 'Admin sign-in is required.'
                    : 'You are not authorized to access this resource.',
            ], $role === null ? 401 : 403)->header('Cache-Control', 'no-store');
        }

        if ($role === 'admin') {
            return redirect()->route('admin');
        }

        if ($role === 'vendor') {
            return redirect()->route('vendor');
        }

        if ($role !== null) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('user');
    }

    private function sessionRole(Request $request): ?string
    {
        if ((int) $request->session()->get('admin_id', 0) > 0) {
            return 'admin';
        }

        if ((int) $request->session()->get('vendor_id', 0) > 0) {
            return 'vendor';
        }

        $userRole = $request->session()->get('user_role');
        if ((int) $request->session()->get('user_id', 0) > 0
            && is_string($userRole)
            && in_array($userRole, self::USER_ROLES, true)) {
            return $userRole;
        }

        return null;
    }
}
