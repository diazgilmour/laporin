<?php

use Illuminate\Support\Facades\Route;

Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim($path, '/');
    abort_if(str_contains($cleanPath, '..'), 403);

    $fullPath = storage_path('app/public/' . $cleanPath);
    abort_unless(file_exists($fullPath), 404);

    return response()->file($fullPath, [
        'Access-Control-Allow-Origin' => '*',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*');