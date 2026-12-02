<?php

use App\Http\Controllers\Admin\BookingReviewController;
use App\Http\Controllers\Admin\HandoverController;
use App\Http\Controllers\Admin\AssetManagementController;
use App\Http\Controllers\Admin\AccountManagementController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route(auth()->user()->homeRoute()))->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil/kata-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/profil/kata-sandi', [PasswordController::class, 'update'])->name('password.update');

    // F-03 Katalog (semua role)
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/katalog/{asset}/events', [CatalogController::class, 'events'])->name('catalog.events');
    Route::get('/katalog/{asset}', [CatalogController::class, 'show'])->name('catalog.show');

    // F-07 Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');

    // Peminjam: F-04, F-07, F-12
    Route::middleware('role:peminjam')->group(function () {
        Route::get('/pengajuan', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/pengajuan/baru', [BookingController::class, 'create'])->name('bookings.create');
        Route::post('/pengajuan', [BookingController::class, 'store'])->middleware('throttle:booking')->name('bookings.store');
        Route::post('/pengajuan/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    });

    // Detail dan bukti: pemilik atau admin (dicek di controller)
    Route::get('/pengajuan/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/pengajuan/{booking}/bukti', [BookingController::class, 'proof'])->name('bookings.proof');

    // Admin Sarpras dan Super Admin: F-06, F-08
    Route::middleware('role:admin_sarpras,super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/aset', [AssetManagementController::class, 'index'])->name('assets.index');
        Route::get('/aset/baru', [AssetManagementController::class, 'create'])->name('assets.create');
        Route::post('/aset', [AssetManagementController::class, 'store'])->name('assets.store');
        Route::get('/aset/{asset}/ubah', [AssetManagementController::class, 'edit'])->name('assets.edit');
        Route::put('/aset/{asset}', [AssetManagementController::class, 'update'])->name('assets.update');
        Route::delete('/aset/{asset}', [AssetManagementController::class, 'destroy'])->name('assets.destroy');
        Route::get('/kategori', [AssetManagementController::class, 'categories'])->name('categories.index');
        Route::post('/kategori', [AssetManagementController::class, 'storeCategory'])->name('categories.store');
        Route::put('/kategori/{category}', [AssetManagementController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/kategori/{category}', [AssetManagementController::class, 'destroyCategory'])->name('categories.destroy');

        Route::get('/pengajuan', [BookingReviewController::class, 'index'])->name('bookings.index');
        Route::get('/pengajuan/{booking}', [BookingReviewController::class, 'show'])->name('bookings.show');
        Route::get('/pengajuan/{booking}/surat', [BookingReviewController::class, 'letter'])->name('bookings.letter');
        Route::post('/pengajuan/{booking}/setujui', [BookingReviewController::class, 'approve'])->name('bookings.approve');
        Route::post('/pengajuan/{booking}/tolak', [BookingReviewController::class, 'reject'])->name('bookings.reject');
    });

    Route::get('/laporan', [ReportController::class, 'index'])
        ->middleware('role:pimpinan,admin_sarpras,super_admin')->name('reports.index');
    Route::get('/laporan/pdf', [ReportController::class, 'pdf'])
        ->middleware('role:pimpinan,admin_sarpras,super_admin')->name('reports.pdf');

    Route::middleware('role:admin_sarpras,super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/serah-terima', [HandoverController::class, 'index'])->name('handover.index');
        Route::post('/serah-terima/{booking}/ambil', [HandoverController::class, 'checkout'])->name('handover.checkout');
        Route::post('/serah-terima/{booking}/kembali', [HandoverController::class, 'checkin'])->name('handover.checkin');
    });

    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/akun', [AccountManagementController::class, 'index'])->name('accounts.index');
        Route::post('/akun', [AccountManagementController::class, 'store'])->name('accounts.store');
        Route::put('/akun/{user}', [AccountManagementController::class, 'update'])->name('accounts.update');
        Route::patch('/akun/{user}/status', [AccountManagementController::class, 'toggleActive'])->name('accounts.toggleActive');
        Route::patch('/akun/{user}/buka-kunci', [AccountManagementController::class, 'unlock'])->name('accounts.unlock');
        Route::post('/akun/{user}/reset-kata-sandi', [AccountManagementController::class, 'resetPassword'])->name('accounts.resetPassword');
    });
});
