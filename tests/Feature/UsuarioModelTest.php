<?php
// tests/Feature/UsuarioModelTest.php

use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('usuario authenticates against password_hash and exposes its role permission codes', function () {
    $this->seed();

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();

    expect($admin->getAuthPassword())->toBe($admin->password_hash);
    expect(Hash::check('CafeSigev2026!', $admin->getAuthPassword()))->toBeTrue();
    expect($admin->rol->nombre)->toBe('Administrador');
    expect($admin->rol->permisos()->pluck('codigo'))->toHaveCount(28);
    expect($admin->timestamps)->toBeFalse();
});
