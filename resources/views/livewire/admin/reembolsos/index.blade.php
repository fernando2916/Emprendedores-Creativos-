<div class="mx-auto max-w-7xl">

    <div class="mb-7">
        <h1 class="text-2xl font-bold">
            Solicitudes de reembolso
        </h1>

        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Consulta y revisa las solicitudes de reembolso de los clientes.
        </p>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">

        @foreach ([
            ['label' => 'Total', 'value' => $resumen['total']],
            ['label' => 'Pendientes de revisión', 'value' => $resumen['solicitados']],
            ['label' => 'Aprobados', 'value' => $resumen['aprobados']],
            ['label' => 'Rechazados', 'value' => $resumen['rechazados']],
            ['label' => 'Requieren revisión', 'value' => $resumen['requieren_revision']],
        ] as $tarjeta)

            <div class="rounded-xl border border-gray-200 bg-light-200 p-4 dark:border-gray-700 dark:bg-cont-300">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ $tarjeta['label'] }}
                </p>

                <p class="mt-2 text-2xl font-bold tabular-nums">
                    {{ number_format($tarjeta['value']) }}
                </p>
            </div>

        @endforeach

    </div>

    <div class="mb-6 rounded-xl border border-gray-200 bg-light-200 p-5 dark:border-gray-700 dark:bg-cont-300">

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

            <input
                type="search"
                wire:model.live.debounce.400ms="busqueda"
                placeholder="Buscar por pedido, cliente o motivo..."
                class="w-full rounded-lg border border-gray-300 bg-cont-200 px-4 py-3 text-sm dark:border-gray-700 dark:bg-cont-400"
            >

            <select
                wire:model.live="estado"
                class="rounded-lg border border-gray-300 bg-cont-200 px-4 py-3 text-sm dark:border-gray-700 dark:bg-cont-400"
            >
                <option value="todos">Todos los estados</option>
                <option value="solicitado">Solicitados</option>
                <option value="aprobado">Aprobados</option>
                <option value="rechazado">Rechazados</option>
                <option value="procesando">Procesando</option>
                <option value="reembolsado">Reembolsados</option>
                <option value="requiere_revision">Requieren revisión</option>
            </select>

        </div>

        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
            {{ $solicitudes->total() }}
            {{ $solicitudes->total() === 1 ? 'solicitud encontrada' : 'solicitudes encontradas' }}
        </p>

    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-cont-200 dark:border-gray-700 dark:bg-cont-400">

        <div class="overflow-x-auto">

            <table class="w-full min-w-225 text-left text-sm">

                <thead class="bg-light-200 text-xs uppercase text-gray-600 dark:bg-cont-300 dark:text-gray-300">
                    <tr>
                        <th class="px-5 py-4">Pedido</th>
                        <th class="px-5 py-4">Cliente</th>
                        <th class="px-5 py-4">Importe</th>
                        <th class="px-5 py-4">Solicitud</th>
                        <th class="px-5 py-4">Estado</th>
                        <th class="px-5 py-4">Acciones</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                    @forelse ($solicitudes as $solicitud)

                        <tr class="hover:bg-light-200/60 dark:hover:bg-cont-300/60">

                            <td class="px-5 py-4">
                                <p class="font-semibold">
                                    {{ $solicitud->orden?->numero ?? 'Pedido no disponible' }}
                                </p>

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    ID solicitud: {{ $solicitud->id }}
                                </p>
                            </td>

                            <td class="px-5 py-4">
                                <p class="font-medium">
                                    {{ $solicitud->cliente?->nombre_completo ?? 'Cliente no disponible' }}
                                </p>

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $solicitud->cliente?->email }}
                                </p>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="font-semibold">
                                    ${{ number_format($solicitud->importe, 2) }} MXN
                                </p>

                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ ucfirst($solicitud->tipo) }}
                                </p>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                {{ $solicitud->solicitado_at?->format('d/m/Y H:i') }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full bg-light-300 px-3 py-1 text-xs font-semibold dark:bg-cont-300">
                                    {{ ucfirst(str_replace('_', ' ', $solicitud->estado)) }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <a
                                    wire:navigate
                                    href="{{ route('reembolso.show', $solicitud->id) }}"
                                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold hover:bg-light-200 dark:border-gray-600 dark:hover:bg-cont-300"
                                >
                                    <i class="fa-solid fa-eye"></i>
                                    Revisar
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <i class="fa-solid fa-rotate-left mb-3 text-3xl text-gray-400"></i>

                                <p class="font-semibold">
                                    No hay solicitudes de reembolso.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if ($solicitudes->hasPages())
            <div class="border-t border-gray-200 p-4 dark:border-gray-700">
                {{ $solicitudes->links() }}
            </div>
        @endif

    </div>

</div>
