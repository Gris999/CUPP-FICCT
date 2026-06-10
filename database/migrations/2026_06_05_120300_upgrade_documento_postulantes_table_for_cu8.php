<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documento_postulantes', function (Blueprint $table) {
            $table->foreignId('postulante_id')
                ->nullable()
                ->after('id')
                ->constrained('postulantes')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('documento_requisito_id')
                ->nullable()
                ->after('postulante_id')
                ->constrained('documento_requisitos')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('archivo')->default('')->after('documento_requisito_id');
            $table->string('estado')->default('PENDIENTE')->after('archivo');
            $table->text('observacion')->default('')->after('estado');
            $table->timestamp('fecha_envio')->nullable()->after('observacion');
        });

        Schema::table('documento_postulantes', function (Blueprint $table) {
            $table->unique(['postulante_id', 'documento_requisito_id'], 'doc_post_unique');
        });
    }

    public function down(): void
    {
        Schema::table('documento_postulantes', function (Blueprint $table) {
            $table->dropUnique('doc_post_unique');
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('documento_requisito_id');
            $table->dropColumn(['archivo', 'estado', 'observacion', 'fecha_envio']);
        });
    }
};
