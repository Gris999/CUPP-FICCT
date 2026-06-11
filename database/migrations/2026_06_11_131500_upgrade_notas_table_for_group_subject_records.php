<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->foreignId('grupo_id')->nullable()->after('horario_id')->constrained('grupos')->cascadeOnDelete();
            $table->foreignId('materia_id')->nullable()->after('grupo_id')->constrained('materias')->cascadeOnDelete();
        });

        DB::statement('
            UPDATE notas
            SET grupo_id = (
                    SELECT grupo_id
                    FROM horarios
                    WHERE horarios.id = notas.horario_id
                ),
                materia_id = (
                    SELECT materia_id
                    FROM horarios
                    WHERE horarios.id = notas.horario_id
                )
            WHERE horario_id IS NOT NULL
        ');

        Schema::table('notas', function (Blueprint $table) {
            $table->unique(['grupo_id', 'materia_id', 'postulante_id', 'tipo_evaluacion'], 'notas_grupo_materia_postulante_tipo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->dropUnique('notas_grupo_materia_postulante_tipo_unique');
            $table->dropConstrainedForeignId('grupo_id');
            $table->dropConstrainedForeignId('materia_id');
        });
    }
};
