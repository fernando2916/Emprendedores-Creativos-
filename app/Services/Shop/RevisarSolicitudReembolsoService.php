<?php

namespace App\Services\Shop;

use App\Models\Orden;
use App\Models\OrdenReembolso;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RevisarSolicitudReembolsoService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

        public function revisar(
            int $reembolsoId,
            string $decision,
            string $respuesta
        ): OrdenReembolso {
        if (! in_array($decision, ['aprobado', 'rechazado'], true)) {
            throw new DomainException('La decisión indicada no es válida.');
        }

        $respuesta = trim($respuesta);

        if (
            $decision === 'rechazado' &&
            mb_strlen($respuesta) < 10
        ) {
            throw new DomainException(
                'Explica el motivo del rechazo con al menos 10 caracteres.'
            );
        }

        return DB::transaction(function () use (
            $reembolsoId,
            $decision,
            $respuesta
        ) {
            $reembolso = OrdenReembolso::query()
                ->whereKey($reembolsoId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reembolso->estado !== 'solicitado') {
                throw new DomainException(
                    'Esta solicitud ya fue revisada o cambió de estado.'
                );
            }

            $orden = Orden::query()
                ->whereKey($reembolso->orden_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($orden->estado_pago !== 'pagado') {
                throw new DomainException(
                    'No se puede revisar el reembolso porque el pedido no figura como pagado.'
                );
            }

            $reembolso->update([
                'estado' => $decision,
                'revisado_por' => Auth::id(),
                'respuesta_admin' => $respuesta !== ''
                    ? $respuesta
                    : null,
                'revisado_at' => now(),
            ]);

            $orden->update([
                'estado_reembolso' => $decision,
            ]);

            return $reembolso->fresh([
                'orden',
                'cliente',
                'administrador',
            ]);
        }, 3);
    }
}