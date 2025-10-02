<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\VectorController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::post('demo/run', [DashboardController::class, 'runDemo'])->name('demo.run');

Route::resource('assets', AssetController::class);
Route::resource('events', EventController::class)->only(['index', 'show']);
Route::resource('alerts', AlertController::class)->only(['index', 'show']);
Route::get('vectors', [VectorController::class, 'index'])->name('vectors.index');
