<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\SetupAdminController;
use App\Http\Controllers\ReportEvidenceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'index')->name('home');
Route::view('/admin', 'admin')->name('admin');
Route::get('/admin/activities', [ActivityController::class, 'index'])
    ->middleware('foodspot.role:admin')
    ->name('admin.activities');
Route::get('/admin/reports/{report}/evidence', ReportEvidenceController::class)
    ->middleware('foodspot.role:admin')
    ->name('admin.reports.evidence');
Route::view('/user', 'user')->name('user');
Route::get('/dashboard', function (Request $request) {
    if ($request->session()->has('admin_id')) {
        return redirect()->route('admin');
    }

    if ($request->session()->has('vendor_id')) {
        return redirect()->route('vendor');
    }

    if (! in_array($request->session()->get('user_role'), ['customer', 'community', 'development', 'adviser'], true)
        || ! $request->session()->has('user_id')) {
        return redirect()->route('user');
    }

    return view('user');
})->middleware('foodspot.role:customer,community,development,adviser')->name('dashboard');
Route::get('/vendor', function (Request $request) {
    if (! $request->session()->has('vendor_id')) {
        return redirect()->route('user');
    }

    return view('vendor');
})->middleware('foodspot.role:vendor')->name('vendor');
Route::get('/setup-admin', [SetupAdminController::class, 'show'])->name('setup-admin');
Route::post('/setup-admin', [SetupAdminController::class, 'store'])->name('setup-admin.store');

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    $csrfToken = (string) $request->session()->get('csrf_token', '');
    if ($csrfToken === '') {
        $csrfToken = bin2hex(random_bytes(32));
        $request->session()->put('csrf_token', $csrfToken);
    }

    return view('reset-password', [
        'token' => $token,
        'csrfToken' => $csrfToken,
    ]);
})->name('reset-password');

Route::match(['get', 'post'], '/api', ApiController::class)->name('api');
Route::match(['get', 'post'], '/api.php', ApiController::class);

Route::redirect('/index.php', '/');
Route::redirect('/admin.php', '/admin');
Route::redirect('/user.php', '/user');
Route::redirect('/vendor.php', '/vendor');
Route::redirect('/setup-admin.php', '/setup-admin');
