<?php

use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\AuthController;
use App\Livewire\Admin;
use App\Livewire\Member;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::get('/demo/{as}', [AuthController::class, 'demo'])->whereIn('as', ['member', 'admin'])->middleware('throttle:30,1')->name('demo');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', Member\Home::class)->name('home');
    Route::get('/book', Member\BookCourt::class)->name('book');
    Route::get('/bookings', Member\MyBookings::class)->name('bookings');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\Schedule::class)->name('schedule');
        Route::get('/members', Admin\Members::class)->name('members');
        Route::get('/facilities', Admin\Facilities::class)->name('facilities');
        Route::get('/settings', Admin\Settings::class)->name('settings');
        Route::redirect('/rules', '/admin/facilities');
        Route::get('/export', ExportController::class)->name('export');
    });
});
