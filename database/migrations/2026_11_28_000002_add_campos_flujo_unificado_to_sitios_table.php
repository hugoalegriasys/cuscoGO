<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campos nuevos del flujo unificado en el catálogo operativo `sitios`.
 *
 * `historia` alimenta la ficha integral, `imagen` guarda el archivo que sube
 * el administrador y `capacidad` complementa la telemetría de CUS-01/CUS-06.
 * Los guards hasColumn() permiten ejecutar la migración sobre bases que ya
 * tenían algunas columnas, sin duplicarlas ni romper despliegues anteriores.
 */
return new class extends Migration
{
    /**
     * Aplica los campos de contenido, imagen y capacidad del sitio.
     */
    public function up(): void
    {
        Schema::table('sitios', function (Blueprint $table): void {
            if (! Schema::hasColumn('sitios', 'historia')) {
                $table->text('historia')->nullable()->after('descripcion');
            }

            if (! Schema::hasColumn('sitios', 'imagen')) {
                $table->string('imagen', 255)->nullable()->after('historia');
            }

            if (! Schema::hasColumn('sitios', 'capacidad')) {
                $table->unsignedInteger('capacidad')->default(100)->after('imagen');
            }
        });
    }

    /**
     * Revierte únicamente las columnas creadas por esta migración.
     */
    public function down(): void
    {
        Schema::table('sitios', function (Blueprint $table): void {
            if (Schema::hasColumn('sitios', 'capacidad')) {
                $table->dropColumn('capacidad');
            }

            if (Schema::hasColumn('sitios', 'imagen')) {
                $table->dropColumn('imagen');
            }

            if (Schema::hasColumn('sitios', 'historia')) {
                $table->dropColumn('historia');
            }
        });
    }
};
