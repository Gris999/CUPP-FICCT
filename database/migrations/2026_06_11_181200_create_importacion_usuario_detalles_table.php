<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importacion_usuario_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('importacion_usuario_id')->constrained('importacion_usuarios')->cascadeOnDelete();
            $table->unsignedInteger('fila');
            $table->string('email')->nullable();
            $table->string('rol')->nullable();
            $table->string('estado', 30);
            $table->text('mensaje')->nullable();
            $table->json('datos')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importacion_usuario_detalles');
    }
};
