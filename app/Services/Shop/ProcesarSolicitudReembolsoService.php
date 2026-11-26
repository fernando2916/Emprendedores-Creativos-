<?php

namespace App\Services\Shop;

use App\Models\Orden;
use App\Models\OrdenReembolso;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProcesarSolicitudReembolsoService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function solicitar(
            int $ordenId,
            int $clienteId,
            string $motivo,
            ?float $importe = null
        ): OrdenReembolso {

        return DB::transaction(function () use (
            $ordenId,
            $clienteId,
            $motivo,
            $importe
        ) {

            // Bloquear el pedido para evitar solicitudes simultáneas.
            $orden = Orden::query()
                ->whereKey($ordenId)
                ->lockForUpdate()
                ->firstOrFail();

            // Verificar propiedad del pedido.
            if ((int) $orden->user_id !== $clienteId) {
                abort(404);
            }

            // Comprobar que el pago esté confirmado.
            if (
                $orden->estado_pago !== 'pagado' ||
                ! $orden->fecha_pago
            ) {
                throw new DomainException(
                    'Este pedido no tiene un pago confirmado.'
                );
            }

            // No permitir solicitudes duplicadas.
            if ($orden->reembolso()->exists()) {
                throw new DomainException(
                    'Este pedido ya tiene una solicitud de reembolso registrada.'
                );
            }

            // Calcular el plazo desde la confirmación del pago.
            $fechaPago = $orden->fecha_pago->copy();

            $fechaLimite = $fechaPago->copy()->addDays(7);

            // La fecha límite no incluye el instante exacto de vencimiento.
            $ahora = now();

            if ($ahora->greaterThanOrEqualTo($fechaLimite)) {
                throw new DomainException(
                    'El plazo de 7 días para solicitar un reembolso ha finalizado.'
                );
            }

            // Validar el motivo.
            $motivo = trim($motivo);

            if (mb_strlen($motivo) < 10) {
                throw new DomainException(
                    'Explica el motivo de tu solicitud con al menos 10 caracteres.'
                );
            }

            // Validar el importe solicitado.
            $totalOrden = (float) $orden->total;

            $importeSolicitado = $importe ?? $totalOrden;

            if (
                ! is_finite($importeSolicitado) ||
                $importeSolicitado <= 0 ||
                $importeSolicitado > $totalOrden
            ) {
                throw new DomainException(
                    'El importe solicitado no es válido.'
                );
            }

            // Determinar si es total o parcial.
            $tipo = round($importeSolicitado, 2)
                === round($totalOrden, 2)
                    ? 'total'
                    : 'parcial';

            // Registrar la solicitud.
            $reembolso = OrdenReembolso::create([

                'orden_id' => $orden->id,

                'user_id' => $clienteId,

                'importe' => round($importeSolicitado, 2),

                'tipo' => $tipo,

                'motivo' => $motivo,

                'estado' => 'solicitado',

                'solicitado_at' => $ahora,

                'fecha_limite_solicitud' => $fechaLimite,

                'idempotency_key' => (string) Str::uuid(),

            ]);

            // Mantener el resumen de reembolso del pedido.
            $orden->update([
                'estado_reembolso' => 'solicitado',
                'motivo_reembolso' => $motivo,
            ]);

            return $reembolso;

        }, 3);
    }
    
}