<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publicacion_resultados', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')->nullable()->after('id')->constrained('gestiones_academicas')->cascadeOnDelete();
            $table->foreignId('publicado_por')->nullable()->after('gestion_academica_id')->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_publicacion')->nullable()->after('publicado_por');
            $table->string('estado', 20)->default('PUBLICADO')->after('fecha_publicacion');
            $table->text('observacion')->nullable()->after('estado');
            $table->unsignedInteger('total_resultados')->default(0)->after('observacion');
            $table->unsignedInteger('total_admitidos')->default(0)->after('total_resultados');
            $table->unsignedInteger('total_aprobados_sin_cupo')->default(0)->after('total_admitidos');
            $table->unsignedInteger('total_reprobados')->default(0)->after('total_aprobados_sin_cupo');

            $table->unique(['gestion_academica_id', 'estado'], 'publicacion_resultados_gestion_estado_unique');
        });
    }

    public function down(): void
    {
        Schema::table('publicacion_resultados', function (Blueprint $table) {
            $table->dropUnique('publicacion_resultados_gestion_estado_unique');
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropConstrainedForeignId('publicado_por');
            $table->dropColumn([
                'fecha_publicacion',
                'estado',
                'observacion',
                'total_resultados',
                'total_admitidos',
                'total_aprobados_sin_cupo',
                'total_reprobados',
            ]);
        });
    }
};
