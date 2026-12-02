<?php

use Illuminate\Support\Facades\Storage;

test('the r2 disk is configured with the s3 driver and can store and retrieve a file when faked', function () {
    expect(config('filesystems.disks.r2.driver'))->toBe('s3');

    Storage::fake('r2');

    Storage::disk('r2')->put('productos/ejemplo.txt', 'contenido de prueba');

    expect(Storage::disk('r2')->exists('productos/ejemplo.txt'))->toBeTrue();
    expect(Storage::disk('r2')->get('productos/ejemplo.txt'))->toBe('contenido de prueba');
});
