<?php
// database/seeders/DatosArranqueSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatosArranqueSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('empresa')->insert([
            'nit' => '901234567',
            'digito_verificacion' => '8',
            'razon_social' => 'Relatos de Finca S.A.S.',
            'nombre_comercial' => 'Relatos de Finca',
            'direccion' => 'Calle 5 # 38-25',
            'telefono' => '3155551234',
            'email' => 'facturacion@relatosdefinca.com',
            'municipio' => 'Cali',
            'departamento' => 'Valle del Cauca',
            'regimen' => 'Responsable de IVA',
            'responsable_iva' => true,
            'fila_unica' => 1,
        ]);

        $adminId = DB::table('usuarios')->where('email', 'admin@cafesigev.com')->value('id');
        DB::table('resoluciones_facturacion')->insert([
            'numero' => '18764000001234',
            'vendedor_id' => $adminId,
            'prefijo' => 'FE',
            'rango_desde' => 1,
            'rango_hasta' => 5000,
            'consecutivo_actual' => 0,
            'fecha_desde' => '2026-01-01',
            'fecha_hasta' => '2027-12-31',
            'estado' => 'activa',
        ]);

        DB::table('tipos_documento')->insert([
            ['codigo' => 'CC', 'nombre' => 'Cédula de ciudadanía'],
            ['codigo' => 'CE', 'nombre' => 'Cédula de extranjería'],
            ['codigo' => 'NIT', 'nombre' => 'NIT'],
            ['codigo' => 'PP', 'nombre' => 'Pasaporte'],
            ['codigo' => 'TI', 'nombre' => 'Tarjeta de identidad'],
        ]);

        $tipoDocumentoCcId = DB::table('tipos_documento')->where('codigo', 'CC')->value('id');

        DB::table('clientes')->insert([
            'tipo_documento_id' => $tipoDocumentoCcId,
            'documento' => '222222222',
            'nombre' => 'Consumidor final',
            'estado' => 'activo',
        ]);

        DB::table('categorias')->insert([
            ['nombre' => 'Café en grano',        'descripcion' => 'Grano entero, sin moler'],
            ['nombre' => 'Café molido',          'descripcion' => 'Molido listo para preparar'],
            ['nombre' => 'Cápsulas',             'descripcion' => 'Café en cápsulas monodosis'],
            ['nombre' => 'Insumos y accesorios', 'descripcion' => 'Filtros, tazas y equipos de preparación'],
        ]);

        $tiposEtiqueta = [
            ['nombre' => 'Especie',            'descripcion' => 'Especie botánica del café',                          'seleccion_multiple' => false, 'orden' => 1],
            ['nombre' => 'Variedad',           'descripcion' => 'Variedad o cultivar dentro de la especie',           'seleccion_multiple' => true,  'orden' => 2],
            ['nombre' => 'Origen',             'descripcion' => 'Región o finca de procedencia',                      'seleccion_multiple' => true,  'orden' => 3],
            ['nombre' => 'Altitud',            'descripcion' => 'Franja de altura del cultivo',                       'seleccion_multiple' => false, 'orden' => 4],
            ['nombre' => 'Proceso',            'descripcion' => 'Método de beneficio y fermentación tras la cosecha', 'seleccion_multiple' => true,  'orden' => 5],
            ['nombre' => 'Perfil de tueste',   'descripcion' => 'Grado de tueste aplicado por el tostador',           'seleccion_multiple' => false, 'orden' => 6],
            ['nombre' => 'Notas de cata',      'descripcion' => 'Descriptores sensoriales percibidos en taza',        'seleccion_multiple' => true,  'orden' => 7],
            ['nombre' => 'Puntaje',            'descripcion' => 'Banda de puntuación según la escala de la SCA',      'seleccion_multiple' => false, 'orden' => 8],
            ['nombre' => 'Certificación',      'descripcion' => 'Sellos y certificaciones del lote o del productor',  'seleccion_multiple' => true,  'orden' => 9],
            ['nombre' => 'Método recomendado', 'descripcion' => 'Preparaciones en las que este café se luce',         'seleccion_multiple' => true,  'orden' => 10],
        ];
        DB::table('tipos_etiqueta')->insert($tiposEtiqueta);
    }
}
