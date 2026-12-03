<?php
// tests/Feature/SeedersTest.php

use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Falla hasta la Task 11 (modelo App\Models\Usuario todavía no existe) — no es una regresión.
test('seeding creates 3 roles, 31 permisos and the admin user with a working password', function () {
    $this->seed();

    expect(DB::table('roles')->count())->toBe(3);
    expect(DB::table('permisos')->count())->toBe(32);
    expect(DB::table('rol_permisos')->where('rol_id', 1)->count())->toBe(29);
    expect(DB::table('rol_permisos')->where('rol_id', 2)->count())->toBe(12);
    expect(DB::table('rol_permisos')->where('rol_id', 3)->count())->toBe(3);

    expect(DB::table('tipos_documento')->count())->toBe(5);

    expect(DB::table('clientes')->where('documento', '222222222')->value('tipo_documento_id'))->not->toBeNull();

    $admin = Usuario::where('email', 'admin@cafesigev.com')->first();
    expect($admin)->not->toBeNull();
    expect(Hash::check('CafeSigev2026!', $admin->password_hash))->toBeTrue();
    expect($admin->estado)->toBe('activo');
});
