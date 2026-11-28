<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Agrega la columna sitio_id para saber a qué sitio pertenece cada reseña.
    public function up(): void
    {
        Schema::table('resenas', function (Blueprint $table) {
            $table->unsignedBigInteger('sitio_id')->nullable()->after('id')->index();
        });
    }

    // Revierte el cambio eliminando la columna.
    public function down(): void
    {
        Schema::table('resenas', function (Blueprint $table) {
            $table->dropIndex(['sitio_id']);
            $table->dropColumn('sitio_id');
        });
    }
};