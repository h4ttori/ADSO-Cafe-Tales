<?php

use App\Support\Autorizacion;

test('tienePermiso reads the session permission set, never the role name', function () {
    session(['permisos' => ['VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS']]);

    expect(Autorizacion::tienePermiso('VTA_REGISTRAR'))->toBeTrue();
    expect(Autorizacion::tienePermiso('VTA_ANULAR'))->toBeFalse();
});

test('tienePermiso is false with no session permissions set', function () {
    expect(Autorizacion::tienePermiso('VTA_REGISTRAR'))->toBeFalse();
});
