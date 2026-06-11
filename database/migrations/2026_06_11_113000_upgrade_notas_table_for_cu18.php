<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->foreignId('horario_id')->nullable()->after('id')->constrained('horarios')->cascadeOnDelete();
            $table->foreignId('postulante_id')->nullable()->after('horario_id')->constrained('postulantes')->cascadeOnDelete();
            $table->foreignId('registrado_por')->nullable()->after('postulante_id')->constrained('users')->nullOnDelete();
            $table->string('tipo_evaluacion', 40)->default('PARCIAL_1')->after('registrado_por');
            $table->date('fecha_evaluacion')->nullable()->after('tipo_evaluacion');
            $table->decimal('nota', 5, 2)->nullable()->after('fecha_evaluacion');
            $table->text('observacion')->nullable()->after('nota');
            $table->string('estado', 20)->default('REGISTRADA')->after('observacion');

            $table->unique(['horario_id', 'postulante_id', 'tipo_evaluacion'], 'notas_horario_postulante_tipo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('notas', function (Blueprint $table) {
            $table->dropUnique('notas_horario_postulante_tipo_unique');
            $table->dropConstrainedForeignId('horario_id');
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('registrado_por');
            $table->dropColumn(['tipo_evaluacion', 'fecha_evaluacion', 'nota', 'observacion', 'estado']);
        });
    }
};
