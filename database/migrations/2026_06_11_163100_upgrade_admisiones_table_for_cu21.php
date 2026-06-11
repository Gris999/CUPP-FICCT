<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admisiones', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')->nullable()->after('id')->constrained('gestiones_academicas')->cascadeOnDelete();
            $table->foreignId('postulante_id')->nullable()->after('gestion_academica_id')->constrained('postulantes')->cascadeOnDelete();
            $table->foreignId('resultado_academico_id')->nullable()->after('postulante_id')->constrained('resultado_academicos')->cascadeOnDelete();
            $table->foreignId('carrera_asignada_id')->nullable()->after('resultado_academico_id')->constrained('carreras')->nullOnDelete();
            $table->foreignId('procesado_por')->nullable()->after('carrera_asignada_id')->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_procesamiento')->nullable()->after('procesado_por');
            $table->decimal('promedio_final', 5, 2)->nullable()->after('fecha_procesamiento');
            $table->string('preferencia_asignada', 20)->nullable()->after('promedio_final');
            $table->string('estado_admision', 30)->nullable()->after('preferencia_asignada');
            $table->text('observacion')->nullable()->after('estado_admision');

            $table->unique(['gestion_academica_id', 'postulante_id'], 'admisiones_gestion_postulante_unique');
        });
    }

    public function down(): void
    {
        Schema::table('admisiones', function (Blueprint $table) {
            $table->dropUnique('admisiones_gestion_postulante_unique');
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('resultado_academico_id');
            $table->dropConstrainedForeignId('carrera_asignada_id');
            $table->dropConstrainedForeignId('procesado_por');
            $table->dropColumn([
                'fecha_procesamiento',
                'promedio_final',
                'preferencia_asignada',
                'estado_admision',
                'observacion',
            ]);
        });
    }
};
