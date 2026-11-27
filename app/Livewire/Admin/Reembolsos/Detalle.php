<?php

namespace App\Livewire\Admin\Reembolsos;

use App\Models\OrdenReembolso;
use App\Services\Shop\RevisarSolicitudReembolsoService;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

class Detalle extends Component
{
    public OrdenReembolso $reembolso;

    public string $respuestaAdmin = '';

    public function mount(OrdenReembolso $reembolso): void
    {
        $this->reembolso = $reembolso->load([
            'orden.items',
            'cliente',
            'administrador',
        ]);

        $this->respuestaAdmin = $this->reembolso->respuesta_admin ?? '';
    }

    public function revisar(
        string $decision,
        RevisarSolicitudReembolsoService $servicio
    ): void {
        $datos = $this->validate([
            'respuestaAdmin' => [
                'nullable',
                'string',
                'max:3000',
            ],
        ]);

        try {
            $this->reembolso = $servicio->revisar(
                reembolsoId: $this->reembolso->id,
                decision: $decision,
                respuesta: $datos['respuestaAdmin'] ?? '',
            );

            Flux::toast(
                heading: $decision === 'aprobado'
                    ? 'Solicitud aprobada'
                    : 'Solicitud rechazada',
                text: $decision === 'aprobado'
                    ? 'La solicitud quedó aprobada. El reembolso todavía no se ha enviado a Mercado Pago.'
                    : 'La solicitud fue rechazada y se guardó la respuesta.',
                variant: 'success',
            );

        } catch (DomainException $e) {
            Flux::toast(
                heading: 'No se pudo revisar',
                text: $e->getMessage(),
                variant: 'warning',
            );

            $this->actualizarModelo();

        } catch (Throwable $e) {
            report($e);

            Flux::toast(
                heading: 'Error al revisar',
                text: 'Ocurrió un problema al guardar la decisión.',
                variant: 'danger',
            );

            $this->actualizarModelo();
        }
    }

    private function actualizarModelo(): void
    {
        $this->reembolso = OrdenReembolso::query()
            ->with([
                'orden.items',
                'cliente',
                'administrador',
            ])
            ->findOrFail($this->reembolso->id);

        $this->respuestaAdmin = $this->reembolso->respuesta_admin ?? '';
    }

    public function render(): View
    {
        return view('livewire.admin.reembolsos.detalle')
            ->extends('components.layouts.admin')
            ->section('contenido');
    }
}