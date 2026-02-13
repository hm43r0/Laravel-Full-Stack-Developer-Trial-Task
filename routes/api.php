<?php

use App\Http\Controllers\Api\BookingController;
use Illuminate\Support\Facades\Route;

Route::get('/quote', [BookingController::class, 'quote']);
Route::post('/hold', [BookingController::class, 'hold']);
Route::post('/confirm', [BookingController::class, 'confirm']);
