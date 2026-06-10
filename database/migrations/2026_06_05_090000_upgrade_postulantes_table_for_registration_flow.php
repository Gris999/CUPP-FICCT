<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('postulantes', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('codigo_postulante')->nullable()->after('user_id');
            $table->string('estado_postulacion')->default('CUENTA_CREADA')->after('codigo_postulante');
            $table->string('estado_inscripcion')->default('PENDIENTE')->after('estado_postulacion');
            $table->string('estado_documentos')->default('NO_DISPONIBLE')->after('estado_inscripcion');
            $table->string('estado_pago')->default('NO_HABILITADO')->after('estado_documentos');
            $table->string('estado_resultado')->default('NO_DISPONIBLE')->after('estado_pago');
            $table->string('estado_grupo')->default('NO_ASIGNADO')->after('estado_resultado');
            $table->string('estado_evaluacion')->default('NO_HABILITADA')->after('estado_grupo');
            $table->text('observaciones')->default('')->after('estado_evaluacion');
        });

        DB::table('postulantes')
            ->whereNull('codigo_postulante')
            ->update([
                'codigo_postulante' => 'PST-PENDIENTE',
                'estado_postulacion' => 'CUENTA_CREADA',
                'estado_inscripcion' => 'PENDIENTE',
                'estado_documentos' => 'NO_DISPONIBLE',
                'estado_pago' => 'NO_HABILITADO',
                'estado_resultado' => 'NO_DISPONIBLE',
                'estado_grupo' => 'NO_ASIGNADO',
                'estado_evaluacion' => 'NO_HABILITADA',
                'observaciones' => '',
            ]);

        Schema::table('postulantes', function (Blueprint $table) {
            $table->unique('user_id');
            $table->unique('codigo_postulante');
        });
    }

    public function down(): void
    {
        Schema::table('postulantes', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropUnique(['codigo_postulante']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'codigo_postulante',
                'estado_postulacion',
                'estado_inscripcion',
                'estado_documentos',
                'estado_pago',
                'estado_resultado',
                'estado_grupo',
                'estado_evaluacion',
                'observaciones',
            ]);
        });
    }
};
