<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('importacion_usuarios', function (Blueprint $table) {
            $table->foreignId('gestion_academica_id')->nullable()->after('id')->constrained('gestiones_academicas')->nullOnDelete();
            $table->foreignId('subido_por')->nullable()->after('gestion_academica_id')->constrained('users')->nullOnDelete();
            $table->string('archivo_nombre')->nullable()->after('subido_por');
            $table->string('archivo_ruta')->nullable()->after('archivo_nombre');
            $table->string('formato', 10)->nullable()->after('archivo_ruta');
            $table->string('estado', 30)->default('PROCESADO')->after('formato');
            $table->unsignedInteger('total_filas')->default(0)->after('estado');
            $table->unsignedInteger('total_validas')->default(0)->after('total_filas');
            $table->unsignedInteger('total_creadas')->default(0)->after('total_validas');
            $table->unsignedInteger('total_omitidas')->default(0)->after('total_creadas');
            $table->unsignedInteger('total_errores')->default(0)->after('total_omitidas');
            $table->timestamp('fecha_procesamiento')->nullable()->after('total_errores');
            $table->text('resumen_error')->nullable()->after('fecha_procesamiento');
        });
    }

    public function down(): void
    {
        Schema::table('importacion_usuarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gestion_academica_id');
            $table->dropConstrainedForeignId('subido_por');
            $table->dropColumn([
                'archivo_nombre',
                'archivo_ruta',
                'formato',
                'estado',
                'total_filas',
                'total_validas',
                'total_creadas',
                'total_omitidas',
                'total_errores',
                'fecha_procesamiento',
                'resumen_error',
            ]);
        });
    }
};
