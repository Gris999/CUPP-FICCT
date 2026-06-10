<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carreras', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('id');
            $table->string('slug')->nullable()->after('nombre');
            $table->text('descripcion')->default('')->after('slug');
            $table->boolean('activo')->default(true)->after('descripcion');
        });

        DB::table('carreras')->upsert([
            [
                'id' => 1,
                'nombre' => 'Ingenieria en Sistemas',
                'slug' => 'ingenieria-en-sistemas',
                'descripcion' => 'Programa de formacion del CUP para postulantes a Ingenieria en Sistemas.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'nombre' => 'Ingenieria Informatica',
                'slug' => 'ingenieria-informatica',
                'descripcion' => 'Programa de formacion del CUP para postulantes a Ingenieria Informatica.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'nombre' => 'Ingenieria en Redes y Telecomunicaciones',
                'slug' => 'ingenieria-en-redes-y-telecomunicaciones',
                'descripcion' => 'Programa de formacion del CUP para postulantes a Ingenieria en Redes y Telecomunicaciones.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'nombre' => 'Ingenieria en Robotica',
                'slug' => 'ingenieria-en-robotica',
                'descripcion' => 'Programa de formacion del CUP para postulantes a Ingenieria en Robotica.',
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['id'], ['nombre', 'slug', 'descripcion', 'activo', 'updated_at']);

        Schema::table('carreras', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('carreras', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['nombre', 'slug', 'descripcion', 'activo']);
        });
    }
};
