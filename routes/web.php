<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// shortcut: belum dilindungi auth; tambahkan middleware di Fase 3.
Route::view('/dashboard', 'dashboard')->name('dashboard');
