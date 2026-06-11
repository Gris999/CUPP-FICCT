<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resultado_academicos', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')->nullable()->after('id')->constrained('gestiones_academicas')->cascadeOnDelete();
            $table->foreignId('postulante_id')->nullable()->after('gestion_academica_id')->constrained('postulantes')->cascadeOnDelete();
            $table->foreignId('calculado_por')->nullable()->after('postulante_id')->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_calculo')->nullable()->after('calculado_por');
            $table->decimal('promedio_matematica', 5, 2)->nullable()->after('fecha_calculo');
            $table->decimal('promedio_fisica', 5, 2)->nullable()->after('promedio_matematica');
            $table->decimal('promedio_ingles', 5, 2)->nullable()->after('promedio_fisica');
            $table->decimal('promedio_computacion', 5, 2)->nullable()->after('promedio_ingles');
            $table->decimal('promedio_final', 5, 2)->nullable()->after('promedio_computacion');
            $table->string('estado_academico', 20)->nullable()->after('promedio_final');
            $table->text('observacion')->nullable()->after('estado_academico');

            $table->unique(['gestion_academica_id', 'postulante_id'], 'resultado_academicos_gestion_postulante_unique');
        });
    }

    public function down(): void
    {
        Schema::table('resultado_academicos', function (Blueprint $table) {
            $table->dropUnique('resultado_academicos_gestion_postulante_unique');
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('calculado_por');
            $table->dropColumn([
                'fecha_calculo',
                'promedio_matematica',
                'promedio_fisica',
                'promedio_ingles',
                'promedio_computacion',
                'promedio_final',
                'estado_academico',
                'observacion',
            ]);
        });
    }
};
