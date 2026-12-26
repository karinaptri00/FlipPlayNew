<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserMediaController;
use Illuminate\Support\Facades\Route;

// parameters() wajib: tanpa ini Laravel menamai parameternya {medium}
Route::apiResource('media', MediaController::class)
    ->parameters(['media' => 'media']);

Route::get('users/{user}/media', [UserMediaController::class, 'index']);
Route::post('users/{user}/media', [UserMediaController::class, 'store']);
Route::delete('users/{user}/media/{media}', [UserMediaController::class, 'destroy']);
