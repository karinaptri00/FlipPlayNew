<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\StudioMediaController;
use App\Http\Controllers\UserMediaController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);
Route::get('media', [MediaController::class, 'index']);
Route::get('media/{media}', [MediaController::class, 'show']);

// Wajib login
Route::middleware('auth:api')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('me/media', [UserMediaController::class, 'index']);
    Route::post('me/media', [UserMediaController::class, 'store']);
    Route::delete('me/media/{media}', [UserMediaController::class, 'destroy']);

    // Quiz Media Title Guessing
    Route::post('quiz/question', [QuizController::class, 'question']);
    Route::post('quiz/questions/{question}/answer', [QuizController::class, 'answer']);
    Route::get('quiz/score', [QuizController::class, 'score']);

    // Creator Studio
    Route::middleware('role:creator')->prefix('studio')->name('studio.')->group(function () {
        Route::apiResource('media', StudioMediaController::class)
            ->parameters(['media' => 'media']);
        Route::post('media/{media}/cover', [StudioMediaController::class, 'uploadCover']);
    });
});
