<?php

namespace App\Services\Shop;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class CheckoutSnapshotService
{
    private const STORE = 'file';

    private const PREFIX = 'checkout:snapshot:';

    private const LOCK_PREFIX = 'checkout:lock:';

    /**
     * Guarda temporalmente la información de una compra.
     *
     * Por defecto, el snapshot permanece 7 días.
     */
    public function guardar(
        string $referencia,
        array $datos,
        ?int $ttlSegundos = null
    ): void {
        $this->validarReferencia($referencia);

        $ttl = max(
            60,
            $ttlSegundos ?? (int) config(
                'tienda.checkout_snapshot_ttl',
                604800
            )
        );

        Cache::store(self::STORE)->put(
            $this->claveSnapshot($referencia),
            $datos,
            $ttl
        );
    }

    /**
     * Recupera la información temporal de una compra.
     */
    public function obtener(string $referencia): ?array
    {
        $this->validarReferencia($referencia);

        $datos = Cache::store(self::STORE)->get(
            $this->claveSnapshot($referencia)
        );

        return is_array($datos) ? $datos : null;
    }

    /**
     * Comprueba si existe un snapshot.
     */
    public function existe(string $referencia): bool
    {
        $this->validarReferencia($referencia);

        return Cache::store(self::STORE)->has(
            $this->claveSnapshot($referencia)
        );
    }

    /**
     * Elimina el snapshot después de completar el proceso.
     */
    public function eliminar(string $referencia): void
    {
        $this->validarReferencia($referencia);

        Cache::store(self::STORE)->forget(
            $this->claveSnapshot($referencia)
        );
    }

    /**
     * Obtiene un bloqueo para evitar procesar dos veces
     * la misma referencia simultáneamente.
     */
    public function bloquear(
        string $referencia,
        int $segundos = 30
    ): Lock {
        $this->validarReferencia($referencia);

        return Cache::store(self::STORE)->lock(
            self::LOCK_PREFIX . hash('sha256', $referencia),
            max(1, $segundos)
        );
    }

    private function claveSnapshot(string $referencia): string
    {
        return self::PREFIX . hash('sha256', $referencia);
    }

    private function validarReferencia(string $referencia): void
    {
        if (blank($referencia)) {
            throw new InvalidArgumentException(
                'La referencia del checkout es obligatoria.'
            );
        }
    }
}