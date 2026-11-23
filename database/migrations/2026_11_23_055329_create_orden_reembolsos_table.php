<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orden_reembolsos', function (Blueprint $table) {
            $table->id();

            // Una única solicitud por pedido.
            $table->foreignId('orden_id')
                ->unique()
                ->constrained('ordenes')
                ->restrictOnDelete();

            // Cliente que realiza la solicitud.
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Administrador que revisa la solicitud.
            $table->foreignId('revisado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Información de la solicitud.
            $table->decimal('importe', 10, 2);
            $table->string('tipo', 20); // total | parcial

            $table->text('motivo');
            $table->text('respuesta_admin')->nullable();

            // solicitado, aprobado, rechazado,
            // procesando, reembolsado, requiere_revision.
            $table->string('estado', 30)
                ->default('solicitado');

            // Fechas de control.
            $table->timestamp('solicitado_at');
            $table->timestamp('fecha_limite_solicitud');
            $table->timestamp('revisado_at')->nullable();
            $table->timestamp('procesado_at')->nullable();

            // Integración Mercado Pago.
            $table->string('mercadopago_refund_id')
                ->nullable()
                ->unique();

            $table->uuid('idempotency_key')
                ->unique();

            $table->json('respuesta_pasarela')->nullable();
            $table->text('error_pasarela')->nullable();

            $table->index(
            ['estado', 'solicitado_at'],
            'orden_reembolsos_estado_fecha_idx'
            );
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orden_reembolsos');
    }
};