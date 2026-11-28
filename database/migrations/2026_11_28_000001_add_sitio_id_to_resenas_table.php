<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CUS-02: agrega sitio_id para saber a qué sitio pertenece cada reseña.
     *
     * El índice acelera los filtros WHERE sitio_id = ? usados por el promedio
     * y el listado. Se declara nullable para conservar las reseñas antiguas
     * que no tenían sitio asociado; las nuevas siempre llegan con el id de
     * la URL, validado en el controlador.
     */
    public function up(): void
    {
        Schema::table('resenas', function (Blueprint $table) {
            $table->unsignedBigInteger('sitio_id')->nullable()->after('id')->index();
        });
    }

    /**
     * Revierte el cambio eliminando primero el índice y luego la columna.
     */
    public function down(): void
    {
        Schema::table('resenas', function (Blueprint $table) {
            $table->dropIndex(['sitio_id']);
            $table->dropColumn('sitio_id');
        });
    }
};
