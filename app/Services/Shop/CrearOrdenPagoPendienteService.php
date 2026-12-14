<?php

namespace App\Services\Shop;

use App\Models\Orden;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CrearOrdenPagoPendienteService
{
    public function __construct(
        private CheckoutSnapshotService $snapshots
    ) {
    }

    /**
     * Crea una orden de pago pendiente a partir de un snapshot.
     *
     * No confirma el pago, no descuenta inventario,
     * no consume cupones y no vacía el carrito.
     */
    public function crear(array $snapshot): Orden
    {
        $referencia = $snapshot['referencia_checkout'] ?? null;

        if (! is_string($referencia) || blank($referencia)) {
            throw new DomainException(
                'La referencia del checkout es obligatoria.'
            );
        }

        return $this->snapshots
            ->bloquear($referencia, 30)
            ->block(10, function () use ($snapshot, $referencia) {

                return DB::transaction(function () use ($snapshot, $referencia) {

                    /*
                    |--------------------------------------------------------------------------
                    | 1. Validar el snapshot
                    |--------------------------------------------------------------------------
                    */

                    $camposObligatorios = [
                        'user_id',
                        'metodo_pago',
                        'tipo_entrega',
                        'subtotal_original',
                        'descuento_promociones',
                        'descuento_cupon',
                        'subtotal',
                        'costo_envio',
                        'total',
                        'moneda',
                        'items',
                    ];

                    foreach ($camposObligatorios as $campo) {
                        if (! array_key_exists($campo, $snapshot)) {
                            throw new DomainException(
                                "Falta el campo {$campo} en el snapshot."
                            );
                        }
                    }

                    if (! in_array(
                        $snapshot['metodo_pago'],
                        ['efectivo', 'transferencia'],
                        true
                    )) {
                        throw new DomainException(
                            'Este servicio solamente admite efectivo o transferencia bancaria.'
                        );
                    }

                    if (
                        $snapshot['metodo_pago'] === 'efectivo'
                        && $snapshot['tipo_entrega'] !== 'recoger_tienda'
                    ) {
                        throw new DomainException(
                            'El pago en efectivo solamente está disponible para recoger en tienda.'
                        );
                    }

                    if (
                        ! is_array($snapshot['items'])
                        || empty($snapshot['items'])
                    ) {
                        throw new DomainException(
                            'El snapshot no contiene artículos.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | 2. Protección de idempotencia
                    |--------------------------------------------------------------------------
                    */

                    $ordenExistente = Orden::query()
                        ->where('referencia_checkout', $referencia)
                        ->lockForUpdate()
                        ->first();

                    if ($ordenExistente) {

                        if (
                            (int) $ordenExistente->user_id !==
                                (int) $snapshot['user_id']
                            || $ordenExistente->metodo_pago !==
                                $snapshot['metodo_pago']
                        ) {
                            throw new DomainException(
                                'La referencia del checkout ya está vinculada a otra compra.'
                            );
                        }

                        return $ordenExistente->load('items');
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | 3. Crear la orden
                    |--------------------------------------------------------------------------
                    */

                    $orden = Orden::create([
                        'numero' => $this->generarNumeroOrden(),

                        'referencia_checkout' => $referencia,

                        'user_id' => $snapshot['user_id'],

                        'cupon_id' => $snapshot['cupon_id'] ?? null,

                        'cupon_codigo' => $snapshot['cupon_codigo'] ?? null,

                        'estado' => 'pendiente',

                        'estado_pago' => 'pendiente',

                        'metodo_pago' => $snapshot['metodo_pago'],

                        'referencia_pago' => null,

                        'fecha_pago' => null,

                        'tipo_entrega' => $snapshot['tipo_entrega'],

                        'direccion_entrega' =>
                            $snapshot['direccion_entrega'] ?? null,

                        'zona_envio' => $snapshot['zona_envio'] ?? null,

                        'subtotal_original' => $snapshot['subtotal_original'],

                        'descuento_promociones' =>
                            $snapshot['descuento_promociones'],

                        'descuento_cupon' => $snapshot['descuento_cupon'],

                        'subtotal' => $snapshot['subtotal'],

                        'costo_envio' => $snapshot['costo_envio'],

                        'total' => $snapshot['total'],

                        'moneda' => $snapshot['moneda'],
                    ]);

                    /*
                    |--------------------------------------------------------------------------
                    | 4. Copiar los artículos del snapshot
                    |--------------------------------------------------------------------------
                    */

                    foreach ($snapshot['items'] as $item) {

                        $orden->items()->create([
                            'comprable_type' => $item['comprable_type'],
                            'comprable_id' => $item['comprable_id'],
                            'nombre_articulo' => $item['nombre_articulo'],
                            'sku' => $item['sku'] ?? null,
                            'imagen' => $item['imagen'] ?? null,
                            'datos_articulo' => $item['datos_articulo'] ?? [],
                            'cantidad' => $item['cantidad'],
                            'precio_original_unitario' =>
                                $item['precio_original_unitario'],
                            'precio_unitario' => $item['precio_unitario'],
                            'subtotal_original' => $item['subtotal_original'],
                            'subtotal' => $item['subtotal'],
                        ]);
                    }

                    return $orden->fresh('items');

                }, 3);
            });
    }

    /**
     * Genera un número único para la orden.
     */
    private function generarNumeroOrden(): string
    {
        return 'ORD-' .
            now()->format('Ymd') .
            '-' .
            Str::upper(Str::random(8));
    }
}