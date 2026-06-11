<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cierre_notas', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')->nullable()->after('id')->constrained('gestiones_academicas')->cascadeOnDelete();
            $table->unsignedInteger('total_postulantes')->default(0)->after('observacion');
            $table->unsignedInteger('total_registros_esperados')->default(0)->after('total_postulantes');
            $table->unsignedInteger('total_registros_completos')->default(0)->after('total_registros_esperados');

            $table->unique(['gestion_academica_id', 'estado'], 'cierre_notas_gestion_estado_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cierre_notas', function (Blueprint $table) {
            $table->dropUnique('cierre_notas_gestion_estado_unique');
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropColumn(['total_postulantes', 'total_registros_esperados', 'total_registros_completos']);
        });
    }
};
