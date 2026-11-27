<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::get('/', fn () => 'CaféSIGEV — esqueleto en pie.')->middleware('auth');

// Rutas de prueba de zona — provisionales, se reemplazan cuando aterricen
// 01-USR-Usuarios y 03-PRO-Productos.
Route::get('/productos', fn () => 'Zona personal: OK')->middleware(['auth', 'zona:personal']);
Route::get('/usuarios', fn () => 'Zona administrador: OK')->middleware(['auth', 'zona:administrador']);
