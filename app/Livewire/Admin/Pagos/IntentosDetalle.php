<?php

namespace App\Livewire\Admin\Pagos;

use App\Models\CheckoutIntento;
use App\Services\Shop\ActualizarEstadoCheckoutMercadoPagoService;
use App\Services\Shop\MercadoPagoService;
use App\Services\Shop\ProcesarPagoCheckoutService;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Throwable;

class IntentosDetalle extends Component
{
    public CheckoutIntento $intento;

    public function mount(CheckoutIntento $intento): void
    {
        $this->intento = $intento->load([
            'usuario',
            'orden',
            'items',
            'cuponUso',
        ]);
    }

    /**
     * Consulta la operación directamente en Mercado Pago.
     *
     * Nunca se toma como prueba de pago la información
     * enviada por el navegador.
     */
    public function conciliar(
        MercadoPagoService $mercadoPago,
        ActualizarEstadoCheckoutMercadoPagoService $actualizarEstado,
        ProcesarPagoCheckoutService $procesarPago
    ): void {
        if ($this->intento->metodo_pago !== 'mercado_pago') {
            Flux::toast(
                heading: 'Método no compatible',
                text: 'Este intento no fue creado con Mercado Pago.',
                variant: 'warning',
            );

            return;
        }

        if (blank($this->intento->mercadopago_order_id)) {
            Flux::toast(
                heading: 'Sin orden externa',
                text: 'Este intento todavía no tiene una orden registrada en Mercado Pago.',
                variant: 'warning',
            );

            return;
        }

        try {
            // Consultar siempre el estado real en la API.
            $ordenMP = $mercadoPago->consultarOrden(
                (string) $this->intento->mercadopago_order_id
            );

            // Comprobar identidad de la orden.
            if (
                empty($ordenMP->id) ||
                ! hash_equals(
                    (string) $this->intento->mercadopago_order_id,
                    (string) $ordenMP->id
                )
            ) {
                throw new DomainException(
                    'El identificador de la orden no coincide con Mercado Pago.'
                );
            }

            // Comprobar referencia externa.
            if (
                ! hash_equals(
                    (string) $this->intento->referencia_externa,
                    (string) $ordenMP->external_reference
                )
            ) {
                throw new DomainException(
                    'La referencia externa de Mercado Pago no coincide con el intento local.'
                );
            }

            // Comprobar importe.
            $importeEsperado = number_format(
                (float) $this->intento->total,
                2,
                '.',
                ''
            );

            $importeRecibido = number_format(
                (float) $ordenMP->total_amount,
                2,
                '.',
                ''
            );

            if ($importeEsperado !== $importeRecibido) {
                throw new DomainException(
                    'El importe de la orden no coincide con el total del checkout.'
                );
            }

            // Comprobar moneda.
            if (
                strtoupper((string) $this->intento->moneda) !==
                strtoupper((string) $ordenMP->currency)
            ) {
                throw new DomainException(
                    'La moneda de la orden no coincide con el checkout.'
                );
            }

            /*
            * Si Mercado Pago todavía no confirma el pago,
            * únicamente actualizamos el estado y sus metadatos.
            */
            if (
                $ordenMP->status !== 'processed' ||
                $ordenMP->status_detail !== 'accredited'
            ) {
                $actualizarEstado->actualizar(
                    (int) $this->intento->id,
                    [
                        'mercadopago_order_id' => (string) $ordenMP->id,
                        'order_status' => (string) $ordenMP->status,
                        'order_status_detail' => (string) $ordenMP->status_detail,
                        'total_amount' => (string) $ordenMP->total_amount,
                        'currency' => (string) $ordenMP->currency,
                        'total_paid_amount' => (string) $ordenMP->total_paid_amount,
                        'origen_conciliacion' => 'panel_administrativo',
                    ]
                );

                $this->actualizarModelo();

                Flux::toast(
                    heading: 'Consulta completada',
                    text: 'Mercado Pago todavía no reporta un pago acreditado. Se actualizó la información disponible.',
                    variant: 'success',
                );

                return;
            }

            // Obtener pagos de la orden.
            $pagos = collect(
                data_get($ordenMP, 'transactions.payments', [])
            );

            $pagosAcreditados = $pagos->filter(
                fn ($pago) =>
                    data_get($pago, 'status') === 'processed' &&
                    data_get($pago, 'status_detail') === 'accredited'
            )->values();

            // Este flujo espera exactamente un pago acreditado.
            if ($pagosAcreditados->count() !== 1) {
                throw new DomainException(
                    'La orden no contiene exactamente un pago acreditado. Requiere revisión.'
                );
            }

            $pago = $pagosAcreditados->first();

            $pagoId = data_get($pago, 'id');

            $importePagado = number_format(
                (float) data_get($pago, 'paid_amount', 0),
                2,
                '.',
                ''
            );

            $totalPagadoOrden = number_format(
                (float) $ordenMP->total_paid_amount,
                2,
                '.',
                ''
            );

            if (
                empty($pagoId) ||
                $importePagado !== $importeEsperado ||
                $totalPagadoOrden !== $importeEsperado
            ) {
                throw new DomainException(
                    'El importe efectivamente pagado no coincide con el total esperado.'
                );
            }

            /*
            * La misma operación central utilizada por el webhook
            * y por el proceso automático de expiración.
            *
            * El servicio protege la creación de la orden y el
            * descuento de inventario mediante transacciones e idempotencia.
            */
            $ordenLocal = $procesarPago->procesarPagoConfirmado(
                (int) $this->intento->id,
                (string) $pagoId,
                (string) $ordenMP->id,
                [
                    'proveedor' => 'mercado_pago',
                    'origen_conciliacion' => 'panel_administrativo',
                    'mercadopago_order_id' => (string) $ordenMP->id,
                    'mercadopago_payment_id' => (string) $pagoId,
                    'order_status' => (string) $ordenMP->status,
                    'order_status_detail' => (string) $ordenMP->status_detail,
                    'payment_status' => data_get($pago, 'status'),
                    'payment_status_detail' => data_get($pago, 'status_detail'),
                    'paid_amount' => $importePagado,
                    'currency' => (string) $ordenMP->currency,
                ]
            );

            $this->actualizarModelo();

            Flux::toast(
                heading: 'Conciliación completada',
                text: 'El pago fue verificado y quedó vinculado al pedido ' . $ordenLocal->numero . '.',
                variant: 'success',
            );

        } catch (DomainException $e) {
            Log::critical(
                'No fue posible conciliar un intento de pago desde el panel.',
                [
                    'intento_id' => $this->intento->id,
                    'mercadopago_order_id' => $this->intento->mercadopago_order_id,
                    'motivo' => $e->getMessage(),
                ]
            );

            Flux::toast(
                heading: 'Conciliación detenida',
                text: $e->getMessage(),
                variant: 'warning',
            );

        } catch (Throwable $e) {
            report($e);

            Flux::toast(
                heading: 'Error de conciliación',
                text: 'No fue posible consultar o procesar la operación. Revisa los registros del servidor.',
                variant: 'danger',
            );
        }
    }

    private function actualizarModelo(): void
    {
        $this->intento = CheckoutIntento::query()
            ->with([
                'usuario',
                'orden',
                'items',
                'cuponUso',
            ])
            ->findOrFail($this->intento->id);
    }

    public function render(): View
    {
        return view('livewire.admin.pagos.intentos-detalle')
            ->extends('components.layouts.admin')
            ->section('contenido');
    }
}