<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::resource('assets', AssetController::class);
Route::resource('events', EventController::class)->only(['index', 'show']);
Route::resource('alerts', AlertController::class)->only(['index', 'show']);
