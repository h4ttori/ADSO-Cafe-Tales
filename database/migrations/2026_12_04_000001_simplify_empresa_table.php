<?php
// database/migrations/2026_12_04_000001_simplify_empresa_table.php
//
// El plan de implementación FAC+VTA simplifica el formulario de empresa
// respecto al esquema original del esqueleto: quita columnas que no
// aparecen en el CRUD básico y renombra tres columnas a nombres más
// directos en español.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ajustar tamaños antes de renombrar
        Schema::table('empresa', function (Blueprint $table) {
            $table->string('nit', 30)->change();
            $table->string('razon_social', 255)->change();
            $table->string('email', 255)->nullable()->change();
            $table->string('municipio', 100)->change();
            $table->string('departamento', 100)->change();
        });

        // 2. Eliminar columnas que no forman parte del CRUD simplificado
        Schema::table('empresa', function (Blueprint $table) {
            $table->dropColumn(['digito_verificacion', 'nombre_comercial', 'regimen', 'responsable_iva', 'logo']);
        });

        // 3. Renombrar a español directo
        Schema::table('empresa', function (Blueprint $table) {
            $table->renameColumn('razon_social', 'nombre');
            $table->renameColumn('email', 'correo');
            $table->renameColumn('municipio', 'ciudad');
        });
    }

    public function down(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->renameColumn('nombre', 'razon_social');
            $table->renameColumn('correo', 'email');
            $table->renameColumn('ciudad', 'municipio');
        });

        Schema::table('empresa', function (Blueprint $table) {
            $table->char('digito_verificacion', 1)->default('0');
            $table->string('nombre_comercial', 160)->nullable();
            $table->string('regimen', 40)->default('');
            $table->boolean('responsable_iva')->default(true);
            $table->string('logo', 255)->nullable();
        });

        Schema::table('empresa', function (Blueprint $table) {
            $table->string('nit', 20)->change();
            $table->string('razon_social', 160)->change();
            $table->string('email', 120)->nullable()->change();
            $table->string('municipio', 80)->change();
            $table->string('departamento', 80)->change();
        });
    }
};
