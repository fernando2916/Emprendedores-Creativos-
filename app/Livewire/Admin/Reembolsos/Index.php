<?php

namespace App\Livewire\Admin\Reembolsos;

use App\Models\OrdenReembolso;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public string $estado = 'todos';

    public int $porPagina = 15;

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingEstado(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $estadosPermitidos = [
            'solicitado',
            'aprobado',
            'rechazado',
            'procesando',
            'reembolsado',
            'requiere_revision',
        ];

        $solicitudes = OrdenReembolso::query()
            ->with([
                'cliente:id,nombre_completo,email',
                'orden:id,numero,total,estado_pago',
            ])
            ->when(trim($this->busqueda) !== '', function ($query) {
                $termino = trim($this->busqueda);

                $query->where(function ($subquery) use ($termino) {
                    $subquery
                        ->where('motivo', 'like', "%{$termino}%")
                        ->orWhereHas('cliente', function ($cliente) use ($termino) {
                            $cliente
                                ->where('nombre_completo', 'like', "%{$termino}%")
                                ->orWhere('email', 'like', "%{$termino}%");
                        })
                        ->orWhereHas('orden', function ($orden) use ($termino) {
                            $orden->where('numero', 'like', "%{$termino}%");
                        });
                });
            })
            ->when(
                in_array($this->estado, $estadosPermitidos, true),
                fn ($query) => $query->where('estado', $this->estado)
            )
            ->orderByRaw(
                "CASE WHEN estado = 'solicitado' THEN 0 ELSE 1 END"
            )
            ->orderByDesc('solicitado_at')
            ->paginate($this->porPagina);

        $resumen = [
            'total' => OrdenReembolso::count(),

            'solicitados' => OrdenReembolso::where(
                'estado',
                'solicitado'
            )->count(),

            'aprobados' => OrdenReembolso::where(
                'estado',
                'aprobado'
            )->count(),

            'rechazados' => OrdenReembolso::where(
                'estado',
                'rechazado'
            )->count(),

            'requieren_revision' => OrdenReembolso::where(
                'estado',
                'requiere_revision'
            )->count(),
        ];

        return view('livewire.admin.reembolsos.index', [
            'solicitudes' => $solicitudes,
            'resumen' => $resumen,
        ])
            ->extends('components.layouts.admin')
            ->section('contenido');
    }
}