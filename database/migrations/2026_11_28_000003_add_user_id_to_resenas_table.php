<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CUS-02 / flujo unificado: vincular cada reseña con su autor registrado.
 *
 * La columna es nullable para conservar las reseñas históricas creadas antes
 * de existiera el login (las pruebas antiguas siguen publicando como invitado
 * en la ruta numérica). Las reseñas nuevas del flujo unificado siempre llegan
 * con user_id desde la sesión, nunca desde un campo manipulado del formulario.
 */
return new class extends Migration
{
    /**
     * Agrega el autor opcional y un índice para listar reseñas por usuario.
     */
    public function up(): void
    {
        Schema::table('resenas', function (Blueprint $table): void {
            if (! Schema::hasColumn('resenas', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('sitio_id')->index();
            }
        });
    }

    /**
     * Quita primero el índice y después la columna para evitar índices huérfanos.
     */
    public function down(): void
    {
        Schema::table('resenas', function (Blueprint $table): void {
            if (Schema::hasColumn('resenas', 'user_id')) {
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            }
        });
    }
};
