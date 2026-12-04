<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TestimonialController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| Public Routes (Dapat diakses oleh HomeView tanpa login)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::get('/portfolio-data', [SettingController::class, 'getPortfolioData']);
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{id}', [ProjectController::class, 'show']);
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::post('/testimonials', [TestimonialController::class, 'store']);

/*
|--------------------------------------------------------------------------
| Protected Routes (Wajib Header: Authorization: Bearer <token>)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Admin CRUD Project (Sesuai soal CPMK1: tambah, ubah, hapus)
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::put('/projects/{id}', [ProjectController::class, 'update']);
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy']);

    // Admin Settings (Edit About & Upload me.jpg)
    Route::post('/settings/about', [SettingController::class, 'updateAbout']);
    Route::post('/settings/upload-photo', [SettingController::class, 'uploadPhoto']);

    // Admin Testimonials Moderation
    Route::get('/admin/testimonials', [TestimonialController::class, 'adminIndex']);
    Route::patch('/testimonials/{id}/approve', [TestimonialController::class, 'approve']);
});


Route::get('/test-log', function () {
    Log::info('Uji coba log stdout Laravel berhasil', [
        'environment' => config('app.env'),
        'timestamp' => now()->toIso8601String(),
    ]);

    return response()->json(['message' => 'Log berhasil dikirim ke stdout']);
});


Route::get('/health', function () {
    $isHealthy = true;
    $details = [
        'database' => 'ok',
        'cache' => 'ok',
    ];

    // 1. Uji Database Riil (Ping PDO & eksekusi kueri)
    try {
        DB::connection()->getPdo();
        DB::select('SELECT 1');
    } catch (\Throwable $e) {
        $isHealthy = false;
        $details['database'] = 'failed: ' . $e->getMessage();
    }

    // 2. Uji Cache Riil (Write & Read Key)
    try {
        $cacheKey = 'health_ping_' . microtime(true);
        Cache::put($cacheKey, 'pong', 5);
        if (Cache::get($cacheKey) !== 'pong') {
            throw new \Exception('Cache value mismatch');
        }
        Cache::forget($cacheKey);
    } catch (\Throwable $e) {
        $isHealthy = false;
        $details['cache'] = 'failed: ' . $e->getMessage();
    }

    $status = [
        'status' => $isHealthy ? 'healthy' : 'unhealthy',
        'timestamp' => now()->toIso8601String(),
        'services' => $details,
    ];

    return response()->json($status, $isHealthy ? 200 : 503);
});