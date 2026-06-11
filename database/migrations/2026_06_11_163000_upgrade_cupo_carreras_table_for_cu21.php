<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cupo_carreras', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')->nullable()->after('id')->constrained('gestiones_academicas')->cascadeOnDelete();
            $table->foreignId('carrera_id')->nullable()->after('gestion_academica_id')->constrained('carreras')->cascadeOnDelete();
            $table->unsignedInteger('cupos_habilitados')->default(0)->after('carrera_id');
            $table->unsignedInteger('cupos_ocupados')->default(0)->after('cupos_habilitados');
            $table->text('observacion')->nullable()->after('cupos_ocupados');

            $table->unique(['gestion_academica_id', 'carrera_id'], 'cupo_carreras_gestion_carrera_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cupo_carreras', function (Blueprint $table) {
            $table->dropUnique('cupo_carreras_gestion_carrera_unique');
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropConstrainedForeignId('carrera_id');
            $table->dropColumn(['cupos_habilitados', 'cupos_ocupados', 'observacion']);
        });
    }
};
