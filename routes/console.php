<?php

use App\Models\PengaturanNotifikasi;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jam kirim bisa diubah dari halaman Pengaturan, jadi dicek tiap menit alih-alih dailyAt() yang dibaca sekali saat boot.
Schedule::command('healti:cek-kedaluwarsa')
    ->everyMinute()
    ->when(fn (): bool => now()->format('H:i') === substr((string) PengaturanNotifikasi::saatIni()->jadwal, 0, 5));
