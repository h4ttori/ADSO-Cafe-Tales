<?php
// tests/Feature/ConfiguracionBaseDatosTest.php

test('connecting to a non-existent database fails with a message naming the database', function () {
    config(['database.connections.mysql.database' => 'cafesigev_inexistente']);
    \Illuminate\Support\Facades\DB::purge('mysql');

    try {
        \Illuminate\Support\Facades\DB::connection('mysql')->select('SELECT 1');
        $this->fail('Expected a connection failure.');
    } catch (\Illuminate\Database\QueryException $e) {
        expect($e->getMessage())->toContain('cafesigev_inexistente');
    }
});
