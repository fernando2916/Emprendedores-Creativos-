<div class="rounded-xl border border-gray-200 bg-cont-200 p-5 dark:border-gray-700 dark:bg-cont-400">

    @if ($orden->reembolso)

        <h2 class="mb-3 font-bold">
            <i class="fa-solid fa-rotate-left mr-2 text-link-100"></i>
            Solicitud de reembolso
        </h2>

        <div class="rounded-lg bg-light-200 p-4 dark:bg-cont-300">

            <p class="text-sm">
                Estado:
                <strong>
                    {{ ucfirst(str_replace('_', ' ', $orden->reembolso->estado)) }}
                </strong>
            </p>

            <p class="mt-2 text-sm">
                Tipo:
                {{ $orden->reembolso->tipo === 'total' ? 'Total' : 'Parcial' }}
            </p>

            <p class="mt-2 text-sm">
                Importe solicitado:
                <strong>
                    ${{ number_format($orden->reembolso->importe, 2) }} MXN
                </strong>
            </p>

            <p class="mt-2 text-sm">
                Fecha de solicitud:
                {{ $orden->reembolso->solicitado_at?->format('d/m/Y H:i') }}
            </p>

            @if ($orden->reembolso->respuesta_admin)
                <div class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <p class="font-semibold">
                        Respuesta de administración
                    </p>

                    <p class="mt-2 text-sm">
                        {{ $orden->reembolso->respuesta_admin }}
                    </p>
                </div>
            @endif

        </div>

    @elseif ($orden->estado_pago !== 'pagado' || !$orden->fecha_pago)

        <h2 class="font-bold">
            Solicitud de reembolso
        </h2>

        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            Este pedido todavía no tiene un pago confirmado.
        </p>

    @elseif (now()->greaterThanOrEqualTo($orden->fecha_pago->copy()->addDays(7)))

        <h2 class="font-bold">
            Solicitud de reembolso
        </h2>

        <p class="mt-2 text-sm text-red-600 dark:text-red-400">
            Ya no puedes solicitar un reembolso.
            El plazo de 7 días naturales para solicitarlo ha finalizado.
        </p>

    @else

        <h2 class="mb-3 font-bold">
            <i class="fa-solid fa-rotate-left mr-2 text-link-100"></i>
            Solicitar reembolso
        </h2>

        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
            Puedes solicitar un reembolso durante los 7 días naturales
            posteriores a la confirmación de tu pago.
        </p>

        <p class="mb-4 text-xs text-gray-500 dark:text-gray-400">
            Fecha límite:
            <strong>
                {{ $orden->fecha_pago->copy()->addDays(7)->format('d/m/Y H:i') }}
            </strong>
        </p>

        <form wire:submit="solicitar" class="space-y-4">

            <div>
                <label class="mb-2 block text-sm font-medium">
                    Tipo de reembolso
                </label>

                <select
                    wire:model="tipoSolicitud"
                    class="w-full rounded-lg border border-gray-300 bg-light-200 px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-cont-300"
                >
                    <option value="total">
                        Reembolso total
                    </option>

                    <option value="parcial">
                        Reembolso parcial
                    </option>
                </select>

                @error('tipoSolicitud')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            @if ($tipoSolicitud === 'parcial')
                <div>
                    <label class="mb-2 block text-sm font-medium">
                        Importe solicitado (MXN)
                    </label>

                    <input
                        type="number"
                        wire:model="importe"
                        min="0.01"
                        max="{{ $orden->total }}"
                        step="0.01"
                        placeholder="Ej. 250.00"
                        class="w-full rounded-lg border border-gray-300 bg-light-200 px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-cont-300"
                    >

                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        El máximo es ${{ number_format($orden->total, 2) }} MXN.
                    </p>

                    @error('importe')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div>
                <label class="mb-2 block text-sm font-medium">
                    Motivo de la solicitud
                </label>

                <textarea
                    wire:model="motivo"
                    rows="4"
                    maxlength="2000"
                    placeholder="Explica por qué deseas solicitar el reembolso..."
                    class="w-full rounded-lg border border-gray-300 bg-light-200 px-3 py-2.5 text-sm dark:border-gray-700 dark:bg-cont-300"
                ></textarea>

                @error('motivo')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="solicitar"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-btn-200 px-5 py-3 text-sm font-semibold text-white transition hover:bg-btn-400 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-btn-400 dark:hover:bg-btn-600"
            >
                <span wire:loading.remove wire:target="solicitar">
                    <i class="fa-solid fa-paper-plane mr-1"></i>
                    Registrar solicitud
                </span>

                <span wire:loading wire:target="solicitar">
                    Registrando...
                </span>
            </button>

        </form>

    @endif

</div>
