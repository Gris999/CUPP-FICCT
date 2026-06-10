<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('apellidos')->nullable()->after('name');
            $table->string('telefono')->nullable()->after('email');
            $table->string('documento_identidad')->nullable()->after('telefono');
            $table->string('direccion')->nullable()->after('documento_identidad');
            $table->timestamp('ultimo_acceso')->nullable()->after('remember_token');
        });

        DB::table('users')
            ->where('email', 'admin@cupficct.local')
            ->update([
                'name' => 'Admin',
                'apellidos' => 'Sistema',
                'telefono' => '+591 70000001',
                'documento_identidad' => 'ADM-0001',
                'direccion' => 'Edificio Administrativo FICCT',
            ]);

        DB::table('users')
            ->where('email', 'coordinador@cupficct.local')
            ->update([
                'name' => 'Claudia',
                'apellidos' => 'Vargas',
                'telefono' => '+591 70000002',
                'documento_identidad' => 'COO-0002',
                'direccion' => 'Coordinacion Academica FICCT',
            ]);

        DB::table('users')
            ->where('email', 'autoridad@cupficct.local')
            ->update([
                'name' => 'Jorge',
                'apellidos' => 'Mendez',
                'telefono' => '+591 70000003',
                'documento_identidad' => 'AUT-0003',
                'direccion' => 'Decanato FICCT',
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'apellidos',
                'telefono',
                'documento_identidad',
                'direccion',
                'ultimo_acceso',
            ]);
        });
    }
};
