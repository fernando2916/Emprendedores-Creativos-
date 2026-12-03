<div class="p-4 sm:p-6 space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
            Configuración de transferencia bancaria
        </h1>

        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
            Administra los datos bancarios que se mostrarán a los clientes
            cuando seleccionen transferencia bancaria como método de pago.
        </p>
    </div>

    <div class="max-w-3xl rounded-xl border border-gray-200 dark:border-gray-700
                bg-white dark:bg-gray-900 p-5 sm:p-6">

        <form wire:submit.prevent="guardar" class="space-y-5">

            <div>
                <label for="titular_cuenta"
                    class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Titular de la cuenta
                </label>

                <input
                    id="titular_cuenta"
                    type="text"
                    wire:model="titular_cuenta"
                    maxlength="150"
                    placeholder="Nombre del titular"
                    class="w-full rounded-md border border-gray-300 dark:border-gray-600
                           bg-white dark:bg-gray-800 text-gray-900 dark:text-white
                           focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                >

                @error('titular_cuenta')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="banco"
                    class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Banco
                </label>

                <input
                    id="banco"
                    type="text"
                    wire:model="banco"
                    maxlength="100"
                    placeholder="Nombre del banco"
                    class="w-full rounded-md border border-gray-300 dark:border-gray-600
                           bg-white dark:bg-gray-800 text-gray-900 dark:text-white
                           focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                >

                @error('banco')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="clabe"
                    class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    CLABE interbancaria
                </label>

                <input
                    id="clabe"
                    type="text"
                    wire:model="clabe"
                    maxlength="18"
                    inputmode="numeric"
                    placeholder="18 dígitos"
                    class="w-full rounded-md border border-gray-300 dark:border-gray-600
                           bg-white dark:bg-gray-800 text-gray-900 dark:text-white
                           focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                >

                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Debe contener exactamente 18 dígitos.
                </p>

                @error('clabe')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="numero_cuenta"
                    class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Número de cuenta
                    <span class="text-gray-400">(opcional)</span>
                </label>

                <input
                    id="numero_cuenta"
                    type="text"
                    wire:model="numero_cuenta"
                    maxlength="30"
                    placeholder="Número de cuenta"
                    class="w-full rounded-md border border-gray-300 dark:border-gray-600
                           bg-white dark:bg-gray-800 text-gray-900 dark:text-white
                           focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                >

                @error('numero_cuenta')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="tipo_cuenta"
                    class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Tipo de cuenta
                    <span class="text-gray-400">(opcional)</span>
                </label>

                <input
                    id="tipo_cuenta"
                    type="text"
                    wire:model="tipo_cuenta"
                    maxlength="50"
                    placeholder="Ej. Cuenta de cheques"
                    class="w-full rounded-md border border-gray-300 dark:border-gray-600
                           bg-white dark:bg-gray-800 text-gray-900 dark:text-white
                           focus:ring-2 focus:ring-purple-500 focus:border-purple-500"
                >

                @error('tipo_cuenta')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end pt-3">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="guardar"
                    class="px-5 py-2.5 rounded-md bg-btn-200 text-white
                           hover:bg-btn-400 dark:bg-btn-400 dark:hover:bg-btn-600 disabled:opacity-50
                           disabled:cursor-not-allowed transition cursor-pointer"
                >
                    <span wire:loading.remove wire:target="guardar">
                        Guardar configuración
                    </span>

                    <span wire:loading wire:target="guardar">
                        Guardando...
                    </span>
                </button>
            </div>

        </form>
    </div>

</div>