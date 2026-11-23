<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'beranda')->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/register/berhasil', [RegisterController::class, 'berhasil'])->name('register.berhasil');
});

Route::middleware(['auth', 'akun.aktif'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::view('/dashboard', 'dashboard')->middleware('can:dashboard')->name('dashboard');

    // shortcut: halaman menu berikut masih placeholder; diganti controller di fase masing-masing.
    $segeraHadir = [
        'obat' => ['/obat', 'Manajemen Obat'],
        'kategori' => ['/kategori', 'Kategori Obat'],
        'kasir' => ['/kasir', 'Kasir / Transaksi'],
        'supplier' => ['/supplier', 'Manajemen Supplier'],
        'stock-opname' => ['/stock-opname', 'Stock Opname'],
        'laporan' => ['/laporan', 'Laporan Penjualan'],
        'pengaturan' => ['/pengaturan', 'Pengaturan'],
        'notifikasi' => ['/notifikasi', 'Notifikasi'],
    ];
    foreach ($segeraHadir as $hak => [$url, $judul]) {
        Route::view($url, 'segera-hadir', ['judul' => $judul])->middleware("can:{$hak}")->name("{$hak}.index");
    }

    Route::middleware('can:akun')->prefix('akun')->name('akun.')->controller(AkunController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('/{akun}/setujui', 'setujui')->name('setujui');
        Route::delete('/{akun}/tolak', 'tolak')->name('tolak');
        Route::patch('/{akun}/peran', 'ubahPeran')->name('peran');
        Route::patch('/{akun}/status', 'ubahStatus')->name('status');
        Route::patch('/{akun}/password', 'resetPassword')->name('password');
    });
});
