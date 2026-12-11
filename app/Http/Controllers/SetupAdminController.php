<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SetupAdminController extends Controller
{
    public function show(): View
    {
        try {
            $hasAdmin = DB::table('admins')->exists();
            $databaseReady = true;
            $error = null;
        } catch (QueryException $exception) {
            Log::error('FoodSpot admin setup database error.', ['exception' => $exception]);
            $hasAdmin = true;
            $databaseReady = false;
            $error = 'Cannot connect to the database. Start MySQL and run the Laravel migrations first.';
        }

        return view('setup-admin', compact('hasAdmin', 'databaseReady', 'error'));
    }

    public function store(Request $request): RedirectResponse|View
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        try {
            if (DB::table('admins')->exists()) {
                return redirect()->route('setup-admin')->with('already-created', true);
            }

            $adminId = DB::table('admins')->insertGetId([
                'email' => $validated['email'],
                'password_hash' => Hash::make($validated['password']),
            ]);
            Activity::query()->create([
                'actor_type' => 'admin',
                'actor_id' => $adminId,
                'actor_name' => 'Administrator',
                'action' => 'admin.created',
                'description' => 'The first administrator account was created.',
                'subject_type' => 'admin',
                'subject_id' => $adminId,
                'created_at' => now(),
            ]);
        } catch (QueryException $exception) {
            Log::error('FoodSpot admin setup database error.', ['exception' => $exception]);

            return response()->view('setup-admin', [
                'hasAdmin' => false,
                'databaseReady' => false,
                'error' => 'The admin account could not be created. Check the database connection and try again.',
            ], 500);
        }

        return redirect()->route('setup-admin')->with('created', true);
    }
}
