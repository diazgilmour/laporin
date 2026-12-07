<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ComplaintController;
use App\Http\Controllers\Api\V1\FacilityController;
use App\Http\Controllers\Api\V1\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/files/{path}', function (string $path) {
        $cleanPath = ltrim($path, '/');
        abort_if(str_contains($cleanPath, '..'), 403);
        $fullPath = storage_path('app/public/' . $cleanPath);
        abort_unless(file_exists($fullPath), 404);

        return response()->file($fullPath, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    })->where('path', '.*');

    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/facilities', [FacilityController::class, 'index']);
        Route::post('/facilities', [FacilityController::class, 'store']);

        Route::get('/complaints/me', [ComplaintController::class, 'myComplaints']);
        Route::delete('/complaints/reset', [ComplaintController::class, 'resetAll']);
        Route::post('/complaints', [ComplaintController::class, 'store']);
        Route::get('/complaints', [ComplaintController::class, 'index']);
        Route::get('/complaints/{complaint}', [ComplaintController::class, 'show']);
        Route::patch('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus']);

        Route::get('/reports/monthly', [ReportController::class, 'monthly']);
    });
});