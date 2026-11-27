<?php

use App\Support\Autorizacion;

// Bind Laravel's TestCase just for this file — it's the one Unit test that
// needs session(); keeping the rest of tests/Unit/ on plain PHPUnit avoids
// booting the full container for tests that don't need it.
uses(Tests\TestCase::class);

test('tienePermiso reads the session permission set, never the role name', function () {
    session(['permisos' => ['VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS']]);

    expect(Autorizacion::tienePermiso('VTA_REGISTRAR'))->toBeTrue();
    expect(Autorizacion::tienePermiso('VTA_ANULAR'))->toBeFalse();
});

test('tienePermiso is false with no session permissions set', function () {
    expect(Autorizacion::tienePermiso('VTA_REGISTRAR'))->toBeFalse();
});
