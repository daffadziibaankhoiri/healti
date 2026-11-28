<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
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

    Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard')->name('dashboard');
    Route::middleware('can:laporan')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');
    });

    Route::middleware('can:pengaturan')->group(function () {
        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });
    Route::middleware('can:notifikasi')->prefix('notifikasi')->name('notifikasi.')->controller(NotifikasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::patch('/baca-semua', 'bacaSemua')->name('baca-semua');
        Route::patch('/{notifikasi}/baca', 'baca')->name('baca');
    });

    // Master data: semua peran bisa melihat, hanya `kelola-master` yang bisa mengubah.
    Route::middleware('can:kelola-master')->group(function () {
        Route::resource('kategori', KategoriController::class)->only(['store', 'update', 'destroy']);
        Route::resource('supplier', SupplierController::class)->only(['store', 'update', 'destroy']);
        Route::resource('obat', ObatController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->where(['obat' => '[0-9]+']);
        Route::patch('/obat/{obat}/pulihkan', [ObatController::class, 'pulihkan'])->withTrashed()->name('obat.pulihkan');
    });
    Route::post('/barang-masuk', [BarangMasukController::class, 'store'])->middleware('can:barang-masuk')->name('barang-masuk.store');
    Route::get('/kategori', [KategoriController::class, 'index'])->middleware('can:kategori')->name('kategori.index');
    Route::middleware('can:obat')->group(function () {
        Route::get('/obat', [ObatController::class, 'index'])->name('obat.index');
    });
    Route::middleware('can:supplier')->group(function () {
        Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.index');
        Route::get('/supplier/{supplier}', [SupplierController::class, 'show'])->name('supplier.show');
    });

    Route::middleware('can:kasir')->prefix('kasir')->name('kasir.')->controller(KasirController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{transaksi}/struk', 'struk')->name('struk')->can('view', 'transaksi');
    });

    Route::middleware('can:stock-opname')->group(function () {
        Route::get('/stock-opname', [StockOpnameController::class, 'index'])->name('stock-opname.index');
        Route::post('/stock-opname', [StockOpnameController::class, 'store'])->name('stock-opname.store');
    });
    Route::patch('/stock-opname/{stockOpname}/finalisasi', [StockOpnameController::class, 'finalisasi'])->middleware('can:finalisasi-opname')->name('stock-opname.finalisasi');
    Route::post('/retur', [ReturController::class, 'store'])->middleware('can:ajukan-retur')->name('retur.store');
    Route::middleware('can:setujui-retur')->group(function () {
        Route::patch('/retur/{retur}/setujui', [ReturController::class, 'setujui'])->name('retur.setujui');
        Route::patch('/retur/{retur}/tolak', [ReturController::class, 'tolak'])->name('retur.tolak');
    });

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
