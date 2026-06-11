<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            $table->foreignId('horario_id')->nullable()->after('id')->constrained('horarios')->cascadeOnDelete();
            $table->foreignId('postulante_id')->nullable()->after('horario_id')->constrained('postulantes')->cascadeOnDelete();
            $table->foreignId('registrado_por')->nullable()->after('postulante_id')->constrained('users')->nullOnDelete();
            $table->date('fecha')->nullable()->after('registrado_por');
            $table->string('estado', 20)->default('PRESENTE')->after('fecha');
            $table->text('observacion')->nullable()->after('estado');

            $table->unique(['horario_id', 'postulante_id', 'fecha'], 'asistencias_horario_postulante_fecha_unique');
        });
    }

    public function down(): void
    {
        Schema::table('asistencias', function (Blueprint $table) {
            $table->dropUnique('asistencias_horario_postulante_fecha_unique');
            $table->dropConstrainedForeignId('horario_id');
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('registrado_por');
            $table->dropColumn(['fecha', 'estado', 'observacion']);
        });
    }
};
