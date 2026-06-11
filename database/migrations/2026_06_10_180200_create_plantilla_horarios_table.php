<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantilla_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('turno_id')
                ->constrained('turnos')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('materia_id')
                ->constrained('materias')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('dia');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(['turno_id', 'dia', 'hora_inicio', 'hora_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plantilla_horarios');
    }
};
