<?php

use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\MemberLoginController;
use App\Livewire\DashboardAnggota;
use App\Livewire\DashboardKetua;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::guard('member')->check()) {
        return redirect()->route('dashboard.anggota');
    }

    if (Auth::guard('admin')->check()) {
        return redirect()->route('dashboard.ketua');
    }

    return redirect()->route('login');
});

Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
Route::post('/login', [AdminLoginController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('login.store');
Route::post('/logout', [AdminLoginController::class, 'destroy'])
    ->middleware('auth:admin')
    ->name('logout');

Route::get('/login/anggota', [MemberLoginController::class, 'create'])->name('login.member');
Route::post('/auth/member/challenge', [MemberLoginController::class, 'challenge'])
    ->middleware('throttle:20,1')
    ->name('auth.member.challenge');
Route::post('/auth/member/verify', [MemberLoginController::class, 'verify'])
    ->middleware('throttle:20,1')
    ->name('auth.member.verify');
Route::post('/logout/anggota', [MemberLoginController::class, 'destroy'])
    ->middleware('auth:member')
    ->name('logout.member');

Route::get('/dashboard', function () {
    if (Auth::guard('member')->check()) {
        return redirect()->route('dashboard.anggota');
    }

    if (Auth::guard('admin')->check()) {
        return redirect()->route('dashboard.ketua');
    }

    return redirect()->route('login');
})->name('dashboard');

Route::get('/dashboard/ketua', DashboardKetua::class)
    ->middleware(['auth:admin', 'role:ketua,admin', 'active.account'])
    ->name('dashboard.ketua');

Route::get('/dashboard/anggota', DashboardAnggota::class)
    ->middleware(['auth:member', 'active.account'])
    ->name('dashboard.anggota');
