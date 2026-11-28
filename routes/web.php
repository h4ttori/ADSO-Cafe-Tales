<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\RolPermisoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->name('login.store')->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

Route::get('/registro', [RegistroController::class, 'create'])->name('registro')->middleware('guest');
Route::post('/registro', [RegistroController::class, 'store'])->name('registro.store')->middleware(['guest', 'throttle:5,1']);

Route::get('/', fn () => view('inicio'))->middleware('auth');

// Ruta de prueba de zona — provisional, se reemplaza cuando aterrice
// 03-PRO-Productos.
Route::get('/productos', fn () => 'Zona personal: OK')->middleware(['auth', 'zona:personal']);

Route::middleware(['auth', 'zona:administrador'])->group(function () {
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::post('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.estado');

    Route::get('/roles/permisos', [RolPermisoController::class, 'edit'])->name('roles.permisos.edit');
    Route::post('/roles/permisos', [RolPermisoController::class, 'update'])->name('roles.permisos.update');
});
