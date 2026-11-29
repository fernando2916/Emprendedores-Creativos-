<?php

namespace App\Services\Shop;


use App\Models\CheckoutIntento;
use App\Models\Orden;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CrearOrdenPagoPendienteService
{
    /**
     * Crea una orden para un método de pago manual.
     *
     * No confirma el pago, no descuenta inventario,
     * no consume cupones y no vacía el carrito.
     */
    public function crear(CheckoutIntento $checkoutIntento): Orden
    {
        return DB::transaction(function () use ($checkoutIntento) {

            /*
            |--------------------------------------------------------------------------
            | 1. Bloquear el intento
            |--------------------------------------------------------------------------
            */

            $intento = CheckoutIntento::query()
                ->whereKey($checkoutIntento->id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | 2. Validar el método de pago
            |--------------------------------------------------------------------------
            */

            if (! in_array(
                $intento->metodo_pago,
                ['efectivo', 'transferencia'],
                true
            )) {
                throw new DomainException(
                    'Este servicio solamente admite efectivo o transferencia bancaria.'
                );
            }

            if (
                $intento->metodo_pago === 'efectivo'
                && $intento->tipo_entrega !== 'recoger_tienda'
            ) {
                throw new DomainException(
                    'El pago en efectivo solamente está disponible para recoger en tienda.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 3. Protección de idempotencia
            |--------------------------------------------------------------------------
            */

            if ($intento->orden_id) {

                $ordenExistente = Orden::query()
                    ->with('items')
                    ->findOrFail($intento->orden_id);

                if (
                    $ordenExistente->estado_pago !== 'pendiente'
                    || $ordenExistente->metodo_pago !== $intento->metodo_pago
                ) {
                    throw new DomainException(
                        'El intento ya está vinculado a una orden que no corresponde a un pago pendiente.'
                    );
                }

                return $ordenExistente;
            }

            if ($intento->estado !== 'pendiente') {
                throw new DomainException(
                    'El intento de compra ya no está disponible.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Recuperar los artículos históricos
            |--------------------------------------------------------------------------
            */

            $itemsIntento = $intento->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($itemsIntento->isEmpty()) {
                throw new DomainException(
                    'El intento de compra no contiene artículos.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Crear la orden sin confirmar el pago
            |--------------------------------------------------------------------------
            */

            $orden = Orden::create([

                'numero' => $this->generarNumeroOrden(),

                'user_id' => $intento->user_id,

                'cupon_id' => $intento->cupon_id,

                'cupon_codigo' => $intento->cupon_codigo,

                'estado' => 'pendiente',

                'estado_pago' => 'pendiente',

                'metodo_pago' => $intento->metodo_pago,

                'referencia_pago' => null,

                'fecha_pago' => null,

                'tipo_entrega' => $intento->tipo_entrega,

                'direccion_entrega' => $intento->direccion_entrega,

                'zona_envio' => $intento->zona_envio,

                'subtotal_original' => $intento->subtotal_original,

                'descuento_promociones' => $intento->descuento_promociones,

                'descuento_cupon' => $intento->descuento_cupon,

                'subtotal' => $intento->subtotal,

                'costo_envio' => $intento->costo_envio,

                'total' => $intento->total,

                'moneda' => $intento->moneda,

            ]);

            /*
            |--------------------------------------------------------------------------
            | 6. Copiar los artículos del intento
            |--------------------------------------------------------------------------
            |
            | Utilizamos los precios y atributos históricos.
            | No recalculamos precios ni promociones.
            */

            foreach ($itemsIntento as $item) {

                $orden->items()->create([

                    'comprable_type' => $item->comprable_type,

                    'comprable_id' => $item->comprable_id,

                    'nombre_articulo' => $item->nombre_articulo,

                    'sku' => $item->sku,

                    'imagen' => $item->imagen,

                    'datos_articulo' => $item->datos_articulo,

                    'cantidad' => $item->cantidad,

                    'precio_original_unitario' =>
                        $item->precio_original_unitario,

                    'precio_unitario' => $item->precio_unitario,

                    'subtotal_original' => $item->subtotal_original,

                    'subtotal' => $item->subtotal,

                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Vincular el intento con la orden
            |--------------------------------------------------------------------------
            |
            | El intento permanece pendiente hasta que el pago
            | sea confirmado por el administrador.
            */

            $intento->update([
                'orden_id' => $orden->id,
                'estado' => 'pendiente',
            ]);

            return $orden->fresh([
                'items',
            ]);

        }, 3);
    }

    /**
     * Generar un número único para la orden.
     */
    private function generarNumeroOrden(): string
    {
        return 'ORD-' .
            now()->format('Ymd') .
            '-' .
            Str::upper(Str::random(8));
    }
}