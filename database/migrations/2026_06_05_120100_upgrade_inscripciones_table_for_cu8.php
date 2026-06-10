<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->foreignId('postulante_id')
                ->nullable()
                ->after('id')
                ->constrained('postulantes')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('codigo_inscripcion')->nullable()->after('postulante_id');
            $table->string('estado')->default('BORRADOR')->after('codigo_inscripcion');
            $table->string('colegio_procedencia')->default('')->after('estado');
            $table->string('ciudad_procedencia')->default('')->after('colegio_procedencia');
            $table->foreignId('carrera_primera_opcion_id')
                ->nullable()
                ->after('ciudad_procedencia')
                ->constrained('carreras')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('carrera_segunda_opcion_id')
                ->nullable()
                ->after('carrera_primera_opcion_id')
                ->constrained('carreras')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->boolean('confirmo_datos')->default(false)->after('carrera_segunda_opcion_id');
            $table->timestamp('fecha_envio')->nullable()->after('confirmo_datos');
            $table->text('observaciones')->default('')->after('fecha_envio');
        });

        Schema::table('inscripciones', function (Blueprint $table) {
            $table->unique('postulante_id');
            $table->unique('codigo_inscripcion');
        });
    }

    public function down(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropUnique(['postulante_id']);
            $table->dropUnique(['codigo_inscripcion']);
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('carrera_primera_opcion_id');
            $table->dropConstrainedForeignId('carrera_segunda_opcion_id');
            $table->dropColumn([
                'codigo_inscripcion',
                'estado',
                'colegio_procedencia',
                'ciudad_procedencia',
                'confirmo_datos',
                'fecha_envio',
                'observaciones',
            ]);
        });
    }
};
