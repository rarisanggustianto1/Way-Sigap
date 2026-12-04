<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WebGisController;
use Illuminate\Support\Facades\Route;

// Endpoint Autentikasi Admin
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout']);
Route::get('/auth/me', [AuthController::class, 'me']);

// Endpoint Publik (Hanya Baca / Read-Only untuk Masyarakat)
Route::get('/layers/{layer}', [WebGisController::class, 'getLayer']);
Route::get('/rekomendasi/{titikAwalId}', [WebGisController::class, 'rekomendasiKebijakan']);
Route::get('/export/{layer}', [WebGisController::class, 'exportLayer']);

Route::get('/curah-hujan', [WebGisController::class, 'getCurahHujan']);
Route::get('/curah-hujan/tren', [WebGisController::class, 'getCurahHujanTren']);
Route::get('/curah-hujan/template-csv', [WebGisController::class, 'downloadTemplateCsvCurahHujan']);

// Endpoint Publik Registrasi Rute Evakuasi Warga & Laporan Banjir Masyarakat
Route::post('/evakuasi/pilih-rute', [WebGisController::class, 'pilihRuteEvakuasi']);
Route::get('/evakuasi/ringkasan', [WebGisController::class, 'ringkasanEvakuasi']);
Route::post('/laporan-banjir', [WebGisController::class, 'laporBanjirWarga']);
Route::get('/laporan-banjir/lacak/{kode}', [WebGisController::class, 'lacakLaporanBanjir']);
Route::get('/early-warning', [WebGisController::class, 'earlyWarning']);
Route::get('/executive-summary', [WebGisController::class, 'executiveSummary']);

// Endpoint CRUD & Modifikasi Data (Wajib Login Role Admin)
Route::middleware('admin')->group(function () {
    Route::get('/admin/monitoring-banjir-jalur', [WebGisController::class, 'monitoringBanjirJalur']);
    Route::post('/admin/tes/{id}/reset-kapasitas', [WebGisController::class, 'resetKapasitasTes']);
    Route::get('/admin/laporan-banjir', [WebGisController::class, 'daftarLaporanBanjir']);
    Route::post('/admin/laporan-banjir/{id}/verifikasi', [WebGisController::class, 'verifikasiLaporanBanjir']);
    Route::post('/laporan-banjir/{id}/konfirmasi', [WebGisController::class, 'konfirmasiLaporanBanjir']);

    Route::post('/curah-hujan', [WebGisController::class, 'storeCurahHujan']);
    Route::delete('/curah-hujan/{periode}', [WebGisController::class, 'destroyCurahHujanPeriode']);

    Route::post('/tes', [WebGisController::class, 'storeTes']);
    Route::put('/tes/{id}', [WebGisController::class, 'updateTes']);
    Route::put('/admin/tes/{id}/logistik', [WebGisController::class, 'updateLogistikTes']);
    Route::delete('/tes/{id}', [WebGisController::class, 'destroyTes']);

    Route::post('/banjir', [WebGisController::class, 'storeBanjir']);
    Route::put('/banjir/{id}', [WebGisController::class, 'updateBanjir']);
    Route::delete('/banjir/{id}', [WebGisController::class, 'destroyBanjir']);

    Route::put('/kecamatan/{id}', [WebGisController::class, 'updateKecamatan']);
});
