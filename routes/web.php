<?php

use Illuminate\Support\Facades\Route;

// Portal Publik Masyarakat (Smart-Way Kota Bandar Lampung)
Route::get('/', fn () => view('landing'))->name('home');
Route::get('/peta', fn () => view('peta'))->name('peta');
Route::get('/lapor', fn () => view('lapor'))->name('lapor');
Route::get('/posko', fn () => view('posko'))->name('posko');
Route::get('/legacy', fn () => view('welcome'))->name('legacy');

// Helper guard untuk halaman khusus Admin
$requireAdminView = function (string $viewName) {
    return function () use ($viewName) {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            return redirect()->route('home');
        }

        return view($viewName);
    };
};

// Portal Admin Khusus (Layout & Menu Terpisah: Monitoring, Verifikasi Laporan, CRUD Posko, CRUD Spasial & CH, Analitik)
Route::prefix('admin')->name('admin.')->group(function () use ($requireAdminView) {
    Route::get('/', $requireAdminView('admin.dashboard'))->name('dashboard');
    Route::get('/laporan', $requireAdminView('admin.laporan'))->name('laporan');
    Route::get('/posko', $requireAdminView('admin.posko'))->name('posko');
    Route::get('/spasial', $requireAdminView('admin.spasial'))->name('spasial');
    Route::get('/analitik', $requireAdminView('admin.analitik'))->name('analitik');
});

// Route lama /analitik & /command-center: diarahkan ke Portal Admin jika Admin, atau ke Beranda jika non-admin
Route::get('/analitik', function () {
    if (! auth()->check() || ! auth()->user()->isAdmin()) {
        return redirect()->route('home');
    }

    return redirect()->route('admin.analitik');
})->name('analitik');

Route::get('/command-center', function () {
    if (! auth()->check() || ! auth()->user()->isAdmin()) {
        return redirect()->route('home');
    }

    return redirect()->route('admin.dashboard');
})->name('command-center');
