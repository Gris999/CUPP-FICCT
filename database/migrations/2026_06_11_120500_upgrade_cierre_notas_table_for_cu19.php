<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cierre_notas', function (Blueprint $table) {
            $table->foreignId('horario_id')->nullable()->after('id')->constrained('horarios')->cascadeOnDelete();
            $table->string('tipo_evaluacion', 40)->default('PARCIAL_1')->after('horario_id');
            $table->foreignId('cerrado_por')->nullable()->after('tipo_evaluacion')->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_cierre')->nullable()->after('cerrado_por');
            $table->string('estado', 20)->default('CERRADO')->after('fecha_cierre');
            $table->text('observacion')->nullable()->after('estado');

            $table->unique(['horario_id', 'tipo_evaluacion'], 'cierre_notas_horario_tipo_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cierre_notas', function (Blueprint $table) {
            $table->dropUnique('cierre_notas_horario_tipo_unique');
            $table->dropConstrainedForeignId('horario_id');
            $table->dropConstrainedForeignId('cerrado_por');
            $table->dropColumn(['tipo_evaluacion', 'fecha_cierre', 'estado', 'observacion']);
        });
    }
};
