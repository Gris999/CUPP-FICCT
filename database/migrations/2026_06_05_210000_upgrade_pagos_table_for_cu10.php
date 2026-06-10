<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('postulante_id')
                ->nullable()
                ->after('id')
                ->constrained('postulantes')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('inscripcion_id')
                ->nullable()
                ->after('postulante_id')
                ->constrained('inscripciones')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('metodo_pago')->default('CAJA')->after('inscripcion_id');
            $table->string('estado')->default('BORRADOR')->after('metodo_pago');
            $table->decimal('monto', 10, 2)->default(0)->after('estado');
            $table->string('moneda', 10)->default('BOB')->after('monto');
            $table->date('fecha_pago')->nullable()->after('moneda');
            $table->string('numero_transaccion')->default('')->after('fecha_pago');
            $table->string('referencia_externa')->default('')->after('numero_transaccion');
            $table->string('archivo_comprobante')->default('')->after('referencia_externa');
            $table->text('observacion_postulante')->default('')->after('archivo_comprobante');
            $table->text('observacion_revision')->default('')->after('observacion_postulante');
            $table->timestamp('fecha_envio')->nullable()->after('observacion_revision');
            $table->timestamp('fecha_revision')->nullable()->after('fecha_envio');
            $table->foreignId('revisado_por')
                ->nullable()
                ->after('fecha_revision')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('stripe_payment_intent_id')->default('')->after('revisado_por');
            $table->string('stripe_checkout_session_id')->default('')->after('stripe_payment_intent_id');
            $table->json('payload_pasarela')->nullable()->after('stripe_checkout_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('postulante_id');
            $table->dropConstrainedForeignId('inscripcion_id');
            $table->dropConstrainedForeignId('revisado_por');
            $table->dropColumn([
                'metodo_pago',
                'estado',
                'monto',
                'moneda',
                'fecha_pago',
                'numero_transaccion',
                'referencia_externa',
                'archivo_comprobante',
                'observacion_postulante',
                'observacion_revision',
                'fecha_envio',
                'fecha_revision',
                'stripe_payment_intent_id',
                'stripe_checkout_session_id',
                'payload_pasarela',
            ]);
        });
    }
};
