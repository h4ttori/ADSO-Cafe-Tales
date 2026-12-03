<?php
// database/seeders/RolesPermisosSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('roles')->insert([
            ['id' => 1, 'nombre' => 'Administrador'],
            ['id' => 2, 'nombre' => 'Vendedor'],
            ['id' => 3, 'nombre' => 'Cliente'],
        ]);

        $permisos = [
            ['codigo' => 'USR_ADMINISTRAR',       'modulo' => 'Usuarios',    'descripcion' => 'Crear, editar y desactivar usuarios y asignar sus roles'],
            ['codigo' => 'ROL_ADMINISTRAR',       'modulo' => 'Usuarios',    'descripcion' => 'Modificar los permisos de cada rol'],
            ['codigo' => 'EMP_ADMINISTRAR',       'modulo' => 'Facturación', 'descripcion' => 'Editar los datos del emisor que salen en la factura'],
            ['codigo' => 'RES_ADMINISTRAR',       'modulo' => 'Facturación', 'descripcion' => 'Registrar y activar resoluciones de facturación'],
            ['codigo' => 'CAT_ADMINISTRAR',       'modulo' => 'Categorías',  'descripcion' => 'Administrar las líneas comerciales'],
            ['codigo' => 'ETQ_ADMINISTRAR',       'modulo' => 'Etiquetas',   'descripcion' => 'Administrar tipos de etiqueta y etiquetas'],
            ['codigo' => 'PRO_CREAR',             'modulo' => 'Productos',   'descripcion' => 'Registrar cafés nuevos'],
            ['codigo' => 'PRO_EDITAR',            'modulo' => 'Productos',   'descripcion' => 'Modificar cafés existentes y sus etiquetas'],
            ['codigo' => 'PRO_DESACTIVAR',        'modulo' => 'Productos',   'descripcion' => 'Retirar un café del catálogo'],
            ['codigo' => 'PRO_VER_COSTOS',        'modulo' => 'Productos',   'descripcion' => 'Ver el precio de compra y los márgenes'],
            ['codigo' => 'PRO_VER_TODAS',         'modulo' => 'Productos',   'descripcion' => 'Ver, editar y desactivar los productos de cualquier Vendedor'],
            ['codigo' => 'FIN_ADMINISTRAR',       'modulo' => 'Fincas',      'descripcion' => 'Administrar fincas y asignarles su caficultor'],
            ['codigo' => 'FIN_VER_TODAS',         'modulo' => 'Fincas',      'descripcion' => 'Ver, editar y desactivar las fincas de cualquier Vendedor'],
            ['codigo' => 'CLI_CREAR',             'modulo' => 'Clientes',    'descripcion' => 'Registrar clientes'],
            ['codigo' => 'CLI_EDITAR',            'modulo' => 'Clientes',    'descripcion' => 'Modificar datos de clientes'],
            ['codigo' => 'CLI_DESACTIVAR',        'modulo' => 'Clientes',    'descripcion' => 'Desactivar un cliente'],
            ['codigo' => 'CLI_EDITAR_DOCUMENTO',  'modulo' => 'Clientes',    'descripcion' => 'Modificar el tipo y número de documento de una ficha existente'],
            ['codigo' => 'INV_CONSULTAR',         'modulo' => 'Inventario',  'descripcion' => 'Consultar existencias, lotes y movimientos'],
            ['codigo' => 'INV_ENTRADA',           'modulo' => 'Inventario',  'descripcion' => 'Registrar entrada de mercancía y crear lotes'],
            ['codigo' => 'INV_AJUSTAR',           'modulo' => 'Inventario',  'descripcion' => 'Registrar ajustes, bajas por vencimiento y devoluciones'],
            ['codigo' => 'VTA_REGISTRAR',         'modulo' => 'Ventas',      'descripcion' => 'Registrar una venta y emitir su factura'],
            ['codigo' => 'VTA_CONSULTAR_PROPIAS', 'modulo' => 'Ventas',      'descripcion' => 'Consultar las ventas registradas por uno mismo'],
            ['codigo' => 'VTA_CONSULTAR_TODAS',   'modulo' => 'Ventas',      'descripcion' => 'Consultar las ventas de todos los vendedores'],
            ['codigo' => 'VTA_ANULAR',            'modulo' => 'Ventas',      'descripcion' => 'Anular una venta y devolver el café a su lote'],
            ['codigo' => 'VTA_REIMPRIMIR',        'modulo' => 'Ventas',      'descripcion' => 'Reimprimir o descargar una factura ya emitida'],
            ['codigo' => 'RPT_VER',               'modulo' => 'Reportes',    'descripcion' => 'Consultar los reportes del sistema'],
            ['codigo' => 'OPI_PUBLICAR',          'modulo' => 'Opiniones',   'descripcion' => 'Publicar y editar opiniones propias'],
            ['codigo' => 'OPI_MODERAR',           'modulo' => 'Opiniones',   'descripcion' => 'Desactivar opiniones de cualquier cliente'],
            ['codigo' => 'INS_SOLICITAR',         'modulo' => 'Insignias',   'descripcion' => 'Solicitar la insignia de barista'],
            ['codigo' => 'INS_APROBAR',           'modulo' => 'Insignias',   'descripcion' => 'Aprobar o rechazar solicitudes de insignia'],
            ['codigo' => 'MSG_ESCRIBIR',          'modulo' => 'Mensajería',  'descripcion' => 'Escribir a la tienda desde la cuenta de cliente'],
            ['codigo' => 'MSG_ATENDER',           'modulo' => 'Mensajería',  'descripcion' => 'Leer y responder la bandeja de mensajes de los clientes'],
        ];
        DB::table('permisos')->insert($permisos);

        $idsExcluidosAdmin = DB::table('permisos')
            ->whereIn('codigo', ['OPI_PUBLICAR', 'INS_SOLICITAR', 'MSG_ESCRIBIR'])
            ->pluck('id');
        $idsAdmin = DB::table('permisos')->whereNotIn('id', $idsExcluidosAdmin)->pluck('id');

        $codigosVendedor = ['PRO_CREAR', 'PRO_EDITAR', 'PRO_DESACTIVAR', 'PRO_VER_COSTOS', 'CLI_CREAR', 'CLI_EDITAR',
            'INV_CONSULTAR', 'INV_ENTRADA', 'FIN_ADMINISTRAR', 'VTA_REGISTRAR', 'VTA_CONSULTAR_PROPIAS', 'VTA_REIMPRIMIR', 'MSG_ATENDER'];
        $idsVendedor = DB::table('permisos')->whereIn('codigo', $codigosVendedor)->pluck('id');

        $codigosCliente = ['OPI_PUBLICAR', 'INS_SOLICITAR', 'MSG_ESCRIBIR'];
        $idsCliente = DB::table('permisos')->whereIn('codigo', $codigosCliente)->pluck('id');

        $asignaciones = $idsAdmin->map(fn ($id) => ['rol_id' => 1, 'permiso_id' => $id])
            ->concat($idsVendedor->map(fn ($id) => ['rol_id' => 2, 'permiso_id' => $id]))
            ->concat($idsCliente->map(fn ($id) => ['rol_id' => 3, 'permiso_id' => $id]));

        DB::table('rol_permisos')->insert($asignaciones->toArray());
    }
}
