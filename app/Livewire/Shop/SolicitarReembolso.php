<?php

namespace App\Livewire\Shop;

use App\Models\Orden;
use App\Services\Shop\ProcesarSolicitudReembolsoService;
use DomainException;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Throwable;

class SolicitarReembolso extends Component
{
    public Orden $orden;

    public string $tipoSolicitud = 'total';

    public string $importe = '';

    public string $motivo = '';

    public function mount(Orden $orden): void
    {
        abort_unless(
            (int) $orden->user_id === (int) Auth::id(),
            404
        );

        $this->orden = $orden;

        $this->orden->load('reembolso');
    }

    public function solicitar(
        ProcesarSolicitudReembolsoService $servicio
    ): void {
        $totalOrden = (float) $this->orden->total;

        $reglas = [
            'tipoSolicitud' => 'required|in:total,parcial',
            'motivo' => 'required|string|min:10|max:2000',
        ];

        if ($this->tipoSolicitud === 'parcial') {
            $reglas['importe'] = [
                'required',
                'numeric',
                'gt:0',
                'lte:' . $totalOrden,
            ];
        }

        $datos = $this->validate($reglas, [
            'motivo.required' => 'Debes explicar el motivo de tu solicitud.',
            'motivo.min' => 'El motivo debe tener al menos 10 caracteres.',
            'motivo.max' => 'El motivo no puede superar los 2000 caracteres.',
            'importe.required' => 'Indica el importe que deseas solicitar.',
            'importe.numeric' => 'El importe debe ser un número válido.',
            'importe.gt' => 'El importe debe ser mayor que cero.',
            'importe.lte' => 'El importe no puede superar el total del pedido.',
        ]);

        $importe = $this->tipoSolicitud === 'total'
            ? null
            : (float) $datos['importe'];

        try {
            $servicio->solicitar(
                ordenId: $this->orden->id,
                clienteId: (int) Auth::id(),
                motivo: $datos['motivo'],
                importe: $importe,
            );
        } catch (DomainException $e) {
            Flux::toast(
                heading: 'No se pudo registrar la solicitud',
                text: $e->getMessage(),
                variant: 'warning',
            );

            return;
        } catch (Throwable $e) {
            report($e);

            Flux::toast(
                heading: 'Error al solicitar el reembolso',
                text: 'No fue posible registrar tu solicitud. Inténtalo nuevamente.',
                variant: 'warning',
            );

            return;
        }

        Flux::toast(
            heading: 'Solicitud registrada',
            text: 'Tu solicitud de reembolso quedó registrada para revisión.',
            variant: 'success',
        );

        $this->redirectRoute(
            'pedido.confirmacion',
            ['orden' => $this->orden->id],
            navigate: true
        );
    }

    public function render()
    {
        return view('livewire.shop.solicitar-reembolso');
    }
}