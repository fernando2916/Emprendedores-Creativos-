<div class="mx-auto max-w-5xl">

    <div class="mb-7">
        <a
            href="{{ route('reembolso.index') }}"
            wire:navigate
            class="mb-3 inline-flex items-center gap-2 text-sm text-link-100 hover:underline"
        >
            <i class="fa-solid fa-arrow-left"></i>
            Volver a solicitudes
        </a>

        <h1 class="text-2xl font-bold">
            Revisar solicitud #{{ $reembolso->id }}
        </h1>

        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Pedido {{ $reembolso->orden?->numero }}
        </p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        <div class="space-y-6 lg:col-span-2">

            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-4 text-lg font-bold">
                    Información de la solicitud
                </h2>

                <dl class="space-y-3 text-sm">

                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Cliente</dt>
                        <dd class="mt-1 font-semibold">
                            {{ $reembolso->cliente?->nombre_completo }}
                        </dd>
                        <dd class="text-gray-500 dark:text-gray-400">
                            {{ $reembolso->cliente?->email }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Tipo</dt>
                        <dd class="mt-1 font-semibold">
                            {{ ucfirst($reembolso->tipo) }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Importe solicitado</dt>
                        <dd class="mt-1 text-xl font-bold text-link-100">
                            ${{ number_format($reembolso->importe, 2) }} MXN
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Fecha de solicitud</dt>
                        <dd class="mt-1">
                            {{ $reembolso->solicitado_at?->format('d/m/Y H:i') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Fecha límite del cliente</dt>
                        <dd class="mt-1">
                            {{ $reembolso->fecha_limite_solicitud?->format('d/m/Y H:i') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Motivo del cliente</dt>
                        <dd class="mt-1 whitespace-pre-line">
                            {{ $reembolso->motivo }}
                        </dd>
                    </div>

                </dl>

            </section>

            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-4 text-lg font-bold">
                    Pedido relacionado
                </h2>

                <p class="text-sm">
                    Estado del pedido:
                    <strong>{{ ucfirst(str_replace('_', ' ', $reembolso->orden?->estado ?? '')) }}</strong>
                </p>

                <p class="mt-2 text-sm">
                    Estado del pago:
                    <strong>{{ ucfirst($reembolso->orden?->estado_pago ?? '') }}</strong>
                </p>

                <p class="mt-2 text-sm">
                    Total del pedido:
                    <strong>
                        ${{ number_format((float) ($reembolso->orden?->total ?? 0), 2) }} MXN
                    </strong>
                </p>

                @if ($reembolso->orden)
                    <a
                        href="{{ route('orden.show', $reembolso->orden->id) }}"
                        wire:navigate
                        class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-link-100 hover:underline"
                    >
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        Ver pedido en administración
                    </a>
                @endif

            </section>

        </div>

        <aside class="space-y-6">

            <section class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

                <h2 class="mb-3 text-lg font-bold">
                    Decisión administrativa
                </h2>

                <p class="mb-4 text-sm">
                    Estado actual:
                    <strong>
                        {{ ucfirst(str_replace('_', ' ', $reembolso->estado)) }}
                    </strong>
                </p>

                @if ($reembolso->estado === 'solicitado')

                    <label class="mb-2 block text-sm font-semibold">
                        Respuesta al cliente
                    </label>

                    <textarea
                        wire:model="respuestaAdmin"
                        rows="5"
                        maxlength="3000"
                        placeholder="Escribe una respuesta para el cliente..."
                        class="w-full rounded-lg border border-gray-300 bg-light-200 px-3 py-3 text-sm dark:border-gray-700 dark:bg-cont-300"
                    ></textarea>

                    @error('respuestaAdmin')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror

                    <button
                        type="button"
                        wire:click="revisar('aprobado')"
                        wire:loading.attr="disabled"
                        wire:target="revisar"
                        class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-3 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50"
                    >
                        <i class="fa-solid fa-check"></i>
                        Aprobar solicitud
                    </button>

                    <button
                        type="button"
                        wire:click="revisar('rechazado')"
                        wire:loading.attr="disabled"
                        wire:target="revisar"
                        class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-3 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50"
                    >
                        <i class="fa-solid fa-xmark"></i>
                        Rechazar solicitud
                    </button>

                    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                        Aprobar no ejecuta el reembolso. La operación financiera se realizará en una etapa posterior.
                    </p>

                @else

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Esta solicitud ya fue revisada. No es posible cambiar la decisión desde esta pantalla.
                    </p>

                    @if ($reembolso->respuesta_admin)
                        <div class="mt-4 rounded-lg bg-light-200 p-3 dark:bg-cont-300">
                            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                Respuesta registrada
                            </p>

                            <p class="mt-2 whitespace-pre-line text-sm">
                                {{ $reembolso->respuesta_admin }}
                            </p>
                        </div>
                    @endif

                    @if ($reembolso->administrador)
                        <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                            Revisado por:
                            {{ $reembolso->administrador->nombre_completo }}
                        </p>
                    @endif

                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Fecha:
                        {{ $reembolso->revisado_at?->format('d/m/Y') }}
                    </p>

                @endif

            </section>

        </aside>

    </div>

</div>