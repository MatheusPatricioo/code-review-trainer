<?php

declare(strict_types=1);

use App\Http\Controllers\Reading\ReadingExerciseController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::controller(ReadingExerciseController::class)->prefix('reading')->name('reading.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::get('/{exercise}', 'show')->name('show');
    Route::post('/{exercise}/answer', 'answer')->name('answer');
});
