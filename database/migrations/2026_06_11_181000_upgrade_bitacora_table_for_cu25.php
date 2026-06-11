<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bitacora', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('rol_nombre')->nullable()->after('user_id');
            $table->string('accion', 80)->nullable()->after('rol_nombre');
            $table->string('modulo', 80)->nullable()->after('accion');
            $table->string('entidad_tipo')->nullable()->after('modulo');
            $table->unsignedBigInteger('entidad_id')->nullable()->after('entidad_tipo');
            $table->text('descripcion')->nullable()->after('entidad_id');
            $table->string('ip_address', 45)->nullable()->after('descripcion');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->json('metadata')->nullable()->after('user_agent');
            $table->timestamp('fecha_accion')->nullable()->after('metadata');
        });
    }

    public function down(): void
    {
        Schema::table('bitacora', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'rol_nombre',
                'accion',
                'modulo',
                'entidad_tipo',
                'entidad_id',
                'descripcion',
                'ip_address',
                'user_agent',
                'metadata',
                'fecha_accion',
            ]);
        });
    }
};
