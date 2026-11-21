<div class="mx-auto max-w-7xl">

    @php
        $estados = [
            'pendiente' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
            'procesando' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
            'aprobado' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
            'rechazado' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
            'cancelado' => 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
            'expirado' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
        ];

        $estadoMP = data_get($intento->respuesta_pasarela, 'mercadopago_estado', []);
    @endphp

    {{-- ENCABEZADO --}}
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">

        <div>
            <a
                href="{{ route('pago.intentos.index') }}"
                wire:navigate
                class="mb-3 inline-flex items-center gap-2 text-sm text-link-100 hover:underline"
            >
                <i class="fa-solid fa-arrow-left"></i>
                Volver al historial
            </a>

            <h1 class="text-2xl font-bold">
                Intento de pago #{{ $intento->id }}
            </h1>

            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Creado el {{ $intento->created_at?->format('d/m/Y H:i:s') }}
            </p>
        </div>

        <span class="inline-flex w-fit rounded-full px-4 py-2 text-sm font-semibold {{ $estados[$intento->estado] ?? 'bg-gray-200 text-gray-700' }}">
            {{ ucfirst($intento->estado) }}
        </span>

    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-3">

        {{-- COLUMNA PRINCIPAL --}}
        <div class="space-y-6 xl:col-span-2">

            {{-- DATOS DEL CLIENTE --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-4 text-lg font-bold">
                    <i class="fa-solid fa-user mr-2 text-link-100"></i>
                    Cliente
                </h2>

                <p class="font-semibold">
                    {{ $intento->usuario?->nombre_completo ?? 'Cliente no disponible' }}
                </p>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $intento->usuario?->email ?? 'Sin correo' }}
                </p>

                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    Usuario ID: {{ $intento->user_id }}
                </p>

            </section>

            {{-- ARTÍCULOS DEL CHECKOUT --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-5 text-lg font-bold">
                    <i class="fa-solid fa-cart-shopping mr-2 text-link-100"></i>
                    Artículos del intento
                </h2>

                <div class="space-y-5">

                    @forelse ($intento->items as $item)

                        @php
                            $datos = $item->datos_articulo ?? [];
                            $valores = $datos['valores'] ?? [];
                        @endphp

                        <article
                            wire:key="intento-item-{{ $item->id }}"
                            class="flex gap-4 border-b border-gray-200 pb-5 last:border-0 last:pb-0 dark:border-gray-700"
                        >

                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-light-200 dark:bg-cont-300">

                                @if ($item->imagen)
                                    <img
                                        src="{{ Storage::disk('public')->url($item->imagen) }}"
                                        alt="{{ $item->nombre_articulo }}"
                                        class="h-full w-full object-cover"
                                    >
                                @else
                                    <i class="fa-regular fa-image text-2xl text-gray-400"></i>
                                @endif

                            </div>

                            <div class="min-w-0 flex-1">

                                <h3 class="font-semibold">
                                    {{ $item->nombre_articulo }}
                                </h3>

                                @if ($item->sku)
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        SKU: {{ $item->sku }}
                                    </p>
                                @endif

                                @foreach ($valores as $valor)
                                    <span class="mr-1 mt-1 inline-block rounded bg-light-200 px-2 py-1 text-xs dark:bg-cont-300">
                                        {{ $valor['atributo'] ?? 'Atributo' }}:
                                        {{ $valor['valor'] ?? '' }}
                                    </span>
                                @endforeach

                                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    Cantidad: {{ $item->cantidad }}
                                </p>

                                <p class="mt-1 text-sm">
                                    Precio unitario:
                                    ${{ number_format($item->precio_unitario, 2) }}
                                </p>

                            </div>

                            <div class="shrink-0 text-right">
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Subtotal
                                </p>

                                <p class="font-bold">
                                    ${{ number_format($item->subtotal, 2) }}
                                </p>
                            </div>

                        </article>

                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Este intento no contiene artículos registrados.
                        </p>
                    @endforelse

                </div>

            </section>

            {{-- DATOS DE MERCADO PAGO --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-4 text-lg font-bold">
                    <i class="fa-solid fa-building-columns mr-2 text-link-100"></i>
                    Información de Mercado Pago
                </h2>

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">
                            ID de orden
                        </dt>
                        <dd class="mt-1 break-all text-sm font-medium">
                            {{ $intento->mercadopago_order_id ?? 'No registrado' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">
                            Estado reportado
                        </dt>
                        <dd class="mt-1 text-sm font-medium">
                            {{ data_get($estadoMP, 'order_status', 'Sin consultar') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">
                            Detalle del estado
                        </dt>
                        <dd class="mt-1 text-sm font-medium">
                            {{ data_get($estadoMP, 'order_status_detail', 'Sin información') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">
                            Última consulta
                        </dt>
                        <dd class="mt-1 text-sm font-medium">
                            {{ data_get($estadoMP, 'consultado_en', 'Sin consultar') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">
                            ID del pago
                        </dt>
                        <dd class="mt-1 break-all text-sm font-medium">
                            {{ data_get($estadoMP, 'mercadopago_payment_id', 'No registrado') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-gray-500 dark:text-gray-400">
                            Importe pagado
                        </dt>
                        <dd class="mt-1 text-sm font-medium">
                            @if (data_get($estadoMP, 'paid_amount') !== null)
                                ${{ number_format((float) data_get($estadoMP, 'paid_amount'), 2) }}
                                {{ $intento->moneda }}
                            @else
                                Sin información
                            @endif
                        </dd>
                    </div>

                </dl>

                @if ($intento->metodo_pago === 'mercado_pago' && $intento->mercadopago_order_id)

                    <div class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">

                        <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">
                            Consulta la operación directamente con la API de Mercado Pago y concilia el resultado con los datos locales.
                        </p>

                        <button
                            type="button"
                            wire:click="conciliar"
                            wire:loading.attr="disabled"
                            wire:target="conciliar"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-btn-200 px-5 py-3 text-sm font-semibold text-white transition hover:bg-btn-400 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-btn-400 dark:hover:bg-btn-600 sm:w-auto"
                        >
                            <span wire:loading.remove wire:target="conciliar">
                                <i class="fa-solid fa-arrows-rotate"></i>
                                Consultar y conciliar con Mercado Pago
                            </span>

                            <span wire:loading wire:target="conciliar">
                                <i class="fa-solid fa-spinner fa-spin"></i>
                                Consultando operación...
                            </span>
                        </button>

                    </div>

                @endif

            </section>

            {{-- RESPUESTA DE LA PASARELA --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-3 text-lg font-bold">
                    <i class="fa-solid fa-code mr-2 text-link-100"></i>
                    Datos de auditoría
                </h2>

                <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">
                    Últimos datos registrados de Mercado Pago. Esta información es de consulta.
                </p>

                <pre class="max-h-96 overflow-auto rounded-lg bg-light-200 p-4 text-xs text-gray-700 dark:bg-cont-300 dark:text-gray-200">{{ json_encode($intento->respuesta_pasarela, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'Sin datos registrados' }}</pre>

            </section>

        </div>

        {{-- COLUMNA LATERAL --}}
        <aside class="space-y-6 xl:sticky xl:top-16">

            {{-- RESUMEN ECONÓMICO --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-4 text-lg font-bold">
                    Resumen económico
                </h2>

                <div class="space-y-3 text-sm">

                    <div class="flex justify-between gap-3">
                        <span>Subtotal original</span>
                        <span>${{ number_format($intento->subtotal_original, 2) }}</span>
                    </div>

                    @if ((float) $intento->descuento_promociones > 0)
                        <div class="flex justify-between gap-3 text-green-600 dark:text-green-400">
                            <span>Promociones</span>
                            <span>-${{ number_format($intento->descuento_promociones, 2) }}</span>
                        </div>
                    @endif

                    @if ((float) $intento->descuento_cupon > 0)
                        <div class="flex justify-between gap-3 text-green-600 dark:text-green-400">
                            <span>Cupón {{ $intento->cupon_codigo }}</span>
                            <span>-${{ number_format($intento->descuento_cupon, 2) }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between gap-3">
                        <span>Envío</span>
                        <span>
                            @if ((float) $intento->costo_envio <= 0)
                                Gratis
                            @else
                                ${{ number_format($intento->costo_envio, 2) }}
                            @endif
                        </span>
                    </div>

                    <div class="flex justify-between gap-3 border-t border-gray-200 pt-4 text-lg font-bold dark:border-gray-700">
                        <span>Total</span>
                        <span class="text-link-100">
                            ${{ number_format($intento->total, 2) }}
                            {{ $intento->moneda }}
                        </span>
                    </div>

                </div>

            </section>

            {{-- REFERENCIAS --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-4 text-lg font-bold">
                    Referencias
                </h2>

                <div class="space-y-3 text-sm">

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Referencia externa
                        </p>
                        <p class="mt-1 break-all font-medium">
                            {{ $intento->referencia_externa }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Método de pago
                        </p>
                        <p class="mt-1 font-medium">
                            {{ ucfirst(str_replace('_', ' ', $intento->metodo_pago)) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Fecha de expiración
                        </p>
                        <p class="mt-1 font-medium">
                            {{ $intento->fecha_expiracion?->format('d/m/Y H:i:s') ?? 'No definida' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Fecha de pago
                        </p>
                        <p class="mt-1 font-medium">
                            {{ $intento->fecha_pago?->format('d/m/Y H:i:s') ?? 'Sin pago registrado' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Fecha de liberación
                        </p>
                        <p class="mt-1 font-medium">
                            {{ $intento->fecha_liberacion?->format('d/m/Y H:i:s') ?? 'No aplica' }}
                        </p>
                    </div>

                </div>

            </section>

            {{-- PEDIDO GENERADO --}}
            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-3 text-lg font-bold">
                    Pedido vinculado
                </h2>

                @if ($intento->orden)

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Este intento ya generó un pedido.
                    </p>

                    <a
                        href="{{ route('orden.show', $intento->orden->id) }}"
                        wire:navigate
                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold transition hover:bg-light-200 dark:border-gray-600 dark:hover:bg-cont-300"
                    >
                        <i class="fa-solid fa-box-open"></i>
                        Ver pedido {{ $intento->orden->numero }}
                    </a>

                @else

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Este intento todavía no tiene un pedido local vinculado.
                    </p>

                @endif

            </section>

        </aside>

    </div>

</div>