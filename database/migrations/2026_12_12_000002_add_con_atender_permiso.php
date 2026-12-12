<?php
// database/migrations/2026_12_12_000002_add_con_atender_permiso.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Permiso de la bandeja de contacto. En una base ya sembrada se asigna al
 * Administrador aquí; en una base nueva las migraciones corren antes que el
 * seeder (todavía no hay roles), y RolesPermisosSeeder se lo da al
 * Administrador porque este recibe todo permiso que no esté excluido.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('permisos')->where('codigo', 'CON_ATENDER')->exists()) {
            DB::table('permisos')->insert([
                'codigo' => 'CON_ATENDER',
                'modulo' => 'Contacto',
                'descripcion' => 'Leer y marcar como atendidos los mensajes del formulario de contacto',
            ]);
        }

        $permisoId = DB::table('permisos')->where('codigo', 'CON_ATENDER')->value('id');
        $adminId = DB::table('roles')->where('nombre', 'Administrador')->value('id');

        if ($adminId && ! DB::table('rol_permisos')->where(['rol_id' => $adminId, 'permiso_id' => $permisoId])->exists()) {
            DB::table('rol_permisos')->insert(['rol_id' => $adminId, 'permiso_id' => $permisoId]);
        }
    }

    public function down(): void
    {
        $permisoId = DB::table('permisos')->where('codigo', 'CON_ATENDER')->value('id');

        if ($permisoId) {
            DB::table('rol_permisos')->where('permiso_id', $permisoId)->delete();
            DB::table('permisos')->where('id', $permisoId)->delete();
        }
    }
};
