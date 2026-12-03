<?php

namespace App\Livewire\Admin\Pagos;

use App\Models\ConfiguracionTienda;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ConfiguracionTransferencia extends Component
{
    public string $titular_cuenta = '';

    public string $banco = '';

    public string $clabe = '';

    public ?string $numero_cuenta = null;

    public ?string $tipo_cuenta = null;

    public function mount(): void
    {
        $configuracion = ConfiguracionTienda::query()->first();

        if (! $configuracion) {
            return;
        }

        $this->titular_cuenta = $configuracion->titular_cuenta;
        $this->banco = $configuracion->banco;
        $this->clabe = $configuracion->clabe;
        $this->numero_cuenta = $configuracion->numero_cuenta;
        $this->tipo_cuenta = $configuracion->tipo_cuenta;
    }

    public function guardar(): void
    {
        $datos = $this->validate([
            'titular_cuenta' => [
                'required',
                'string',
                'max:150',
            ],
            'banco' => [
                'required',
                'string',
                'max:100',
            ],
            'clabe' => [
                'required',
                'regex:/^\d{18}$/',
            ],
            'numero_cuenta' => [
                'nullable',
                'string',
                'max:30',
            ],
            'tipo_cuenta' => [
                'nullable',
                'string',
                'max:50',
            ],
        ], [
            'titular_cuenta.required' =>
                'El titular de la cuenta es obligatorio.',
            'banco.required' =>
                'El nombre del banco es obligatorio.',
            'clabe.required' =>
                'La CLABE interbancaria es obligatoria.',
            'clabe.regex' =>
                'La CLABE debe contener exactamente 18 dígitos.',
        ]);

        $configuracion = ConfiguracionTienda::query()->first()
            ?? new ConfiguracionTienda();

        $configuracion->fill($datos);
        $configuracion->save();

        Flux::toast(
            heading: 'Configuración bancaria',
            text: 'Los datos bancarios se guardaron correctamente.',
            variant: 'success',
        );
    }

    public function render(): View
    {
        return view(
            'livewire.admin.pagos.configuracion-transferencia'
        )
            ->extends('components.layouts.admin')
            ->section('contenido');
    }
}