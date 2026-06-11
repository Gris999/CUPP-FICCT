<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gestiones_academicas', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('id');
            $table->string('codigo')->nullable()->after('nombre');
            $table->date('fecha_inicio')->nullable()->after('codigo');
            $table->date('fecha_fin')->nullable()->after('fecha_inicio');
            $table->unsignedSmallInteger('capacidad_maxima_grupo')->default(70)->after('fecha_fin');
            $table->string('estado')->default('PLANIFICACION')->after('capacidad_maxima_grupo');
            $table->boolean('activa')->default(false)->after('estado');
        });

        Schema::table('gestiones_academicas', function (Blueprint $table) {
            $table->unique('codigo');
        });

        Schema::table('materias', function (Blueprint $table) {
            $table->string('codigo')->nullable()->after('id');
            $table->string('nombre')->nullable()->after('codigo');
            $table->text('descripcion')->default('')->after('nombre');
            $table->unsignedSmallInteger('orden')->default(0)->after('descripcion');
            $table->boolean('activa')->default(true)->after('orden');
        });

        Schema::table('materias', function (Blueprint $table) {
            $table->unique('codigo');
        });

        Schema::table('aulas', function (Blueprint $table) {
            $table->string('codigo')->nullable()->after('id');
            $table->unsignedTinyInteger('piso')->default(1)->after('codigo');
            $table->unsignedSmallInteger('capacidad')->default(70)->after('piso');
            $table->boolean('activa')->default(true)->after('capacidad');
        });

        Schema::table('aulas', function (Blueprint $table) {
            $table->unique('codigo');
        });

        Schema::table('docentes', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('codigo_docente')->nullable()->after('user_id');
            $table->string('especialidad')->default('')->after('codigo_docente');
            $table->string('estado')->default('HABILITADO')->after('especialidad');
            $table->text('observaciones')->default('')->after('estado');
        });

        Schema::table('docentes', function (Blueprint $table) {
            $table->unique('user_id');
            $table->unique('codigo_docente');
        });

        Schema::table('grupos', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')
                ->nullable()
                ->after('id')
                ->constrained('gestiones_academicas')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('turno_id')
                ->nullable()
                ->after('gestion_academica_id')
                ->constrained('turnos')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('codigo')->nullable()->after('turno_id');
            $table->string('nombre')->nullable()->after('codigo');
            $table->unsignedSmallInteger('capacidad_maxima')->default(70)->after('nombre');
            $table->unsignedSmallInteger('cantidad_postulantes')->default(0)->after('capacidad_maxima');
            $table->string('estado')->default('PENDIENTE_PROGRAMACION')->after('cantidad_postulantes');
        });

        Schema::table('grupos', function (Blueprint $table) {
            $table->unique(['gestion_academica_id', 'codigo']);
        });

        Schema::table('grupo_postulantes', function (Blueprint $table) {
            $table->foreignId('grupo_id')
                ->nullable()
                ->after('id')
                ->constrained('grupos')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('postulante_id')
                ->nullable()
                ->after('grupo_id')
                ->constrained('postulantes')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->timestamp('fecha_asignacion')->nullable()->after('postulante_id');
            $table->string('estado')->default('ASIGNADO')->after('fecha_asignacion');
        });

        Schema::table('grupo_postulantes', function (Blueprint $table) {
            $table->unique('postulante_id');
        });

        Schema::table('horarios', function (Blueprint $table) {
            $table->foreignId('grupo_id')
                ->nullable()
                ->after('id')
                ->constrained('grupos')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('materia_id')
                ->nullable()
                ->after('grupo_id')
                ->constrained('materias')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('docente_id')
                ->nullable()
                ->after('materia_id')
                ->constrained('docentes')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('aula_id')
                ->nullable()
                ->after('docente_id')
                ->constrained('aulas')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('dia')->default('LUNES')->after('aula_id');
            $table->time('hora_inicio')->nullable()->after('dia');
            $table->time('hora_fin')->nullable()->after('hora_inicio');
            $table->string('estado')->default('PENDIENTE')->after('hora_fin');
        });

        Schema::table('inscripciones', function (Blueprint $table) {
            $table->string('turno_preferido')->nullable()->after('ciudad_procedencia');
        });
    }

    public function down(): void
    {
        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropColumn('turno_preferido');
        });

        Schema::table('horarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('grupo_id');
            $table->dropConstrainedForeignId('materia_id');
            $table->dropConstrainedForeignId('docente_id');
            $table->dropConstrainedForeignId('aula_id');
            $table->dropColumn(['dia', 'hora_inicio', 'hora_fin', 'estado']);
        });

        Schema::table('grupo_postulantes', function (Blueprint $table) {
            $table->dropUnique(['postulante_id']);
            $table->dropConstrainedForeignId('grupo_id');
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropColumn(['fecha_asignacion', 'estado']);
        });

        Schema::table('grupos', function (Blueprint $table) {
            $table->dropUnique(['gestion_academica_id', 'codigo']);
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropConstrainedForeignId('turno_id');
            $table->dropColumn(['codigo', 'nombre', 'capacidad_maxima', 'cantidad_postulantes', 'estado']);
        });

        Schema::table('docentes', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropUnique(['codigo_docente']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['codigo_docente', 'especialidad', 'estado', 'observaciones']);
        });

        Schema::table('aulas', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn(['codigo', 'piso', 'capacidad', 'activa']);
        });

        Schema::table('materias', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn(['codigo', 'nombre', 'descripcion', 'orden', 'activa']);
        });

        Schema::table('gestiones_academicas', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn(['nombre', 'codigo', 'fecha_inicio', 'fecha_fin', 'capacidad_maxima_grupo', 'estado', 'activa']);
        });
    }
};
