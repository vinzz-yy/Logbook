<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'DMW Digital Personal Logbook API',
    'time' => now()->toIso8601String(),
]));
