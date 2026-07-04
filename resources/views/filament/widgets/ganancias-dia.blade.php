<x-filament-widgets::widget>
    <x-filament::section>

        {{-- Encabezado con período --}}
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
                <x-heroicon-o-currency-dollar class="w-5 h-5 text-green-500" />
                <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200">
                    💰 Ganancias
                </h2>
                <span class="text-xs bg-green-100 dark:bg-green-900 text-green-700
                             dark:text-green-300 rounded-full px-3 py-0.5 font-medium">
                    {{ $etiqueta }}
                </span>
            </div>
            <span class="text-xs text-gray-400 flex items-center gap-1">
                <x-heroicon-o-arrow-path class="w-3 h-3" />
                Auto cada 30s
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            {{-- ── Cafetería ────────────────────────────────── --}}
            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-xl border
                        border-blue-100 dark:border-blue-800 p-4">
                <div class="flex items-center gap-2 mb-3">
                    <x-heroicon-o-shopping-bag class="w-4 h-4 text-blue-500" />
                    <h3 class="text-sm font-semibold text-blue-700 dark:text-blue-300">
                        ☕ Cafetería
                    </h3>
                    <span class="ml-auto text-xs bg-blue-100 dark:bg-blue-800
                                 text-blue-600 dark:text-blue-300 rounded-full px-2 py-0.5">
                        {{ $cafe['count'] }} cobros
                    </span>
                </div>
                <div class="space-y-1 text-xs text-gray-500 dark:text-gray-400 mb-3">
                    @if($cafe['efectivo_recibido'] > 0)
                    <div class="flex justify-between">
                        <span>Efectivo recibido</span>
                        <span>Bs. {{ number_format($cafe['efectivo_recibido'], 2) }}</span>
                    </div>
                    <div class="flex justify-between text-orange-500">
                        <span>− Cambios entregados</span>
                        <span>Bs. {{ number_format($cafe['efectivo_cambio'], 2) }}</span>
                    </div>
                    <div class="flex justify-between font-medium text-gray-600 dark:text-gray-300">
                        <span>= Efectivo neto</span>
                        <span>Bs. {{ number_format($cafe['efectivo_neto'], 2) }}</span>
                    </div>
                    @endif
                    @if($cafe['digital_neto'] > 0)
                    <div class="flex justify-between">
                        <span>Pagos digitales</span>
                        <span>Bs. {{ number_format($cafe['digital_neto'], 2) }}</span>
                    </div>
                    @endif
                    @if($cafe_pendiente > 0)
                    <div class="flex justify-between text-yellow-500 pt-1 mt-1
                                border-t border-blue-100 dark:border-blue-700">
                        <span>⏳ Por cobrar</span>
                        <span>Bs. {{ number_format($cafe_pendiente, 2) }}</span>
                    </div>
                    @endif
                    @if($cafe['count'] === 0 && $cafe_pendiente == 0)
                    <p class="text-gray-400 italic">Sin movimientos en este período</p>
                    @endif
                </div>
                <div class="border-t border-blue-200 dark:border-blue-700 pt-2">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-medium text-blue-600 dark:text-blue-300">Ganancia neta</span>
                        <span class="text-lg font-bold text-blue-700 dark:text-blue-200">
                            Bs. {{ number_format($cafe['neto'], 2) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- ── Cabañas ──────────────────────────────────── --}}
            <div class="bg-green-50 dark:bg-green-900/20 rounded-xl border
                        border-green-100 dark:border-green-800 p-4">
                <div class="flex items-center gap-2 mb-3">
                    <x-heroicon-o-home class="w-4 h-4 text-green-500" />
                    <h3 class="text-sm font-semibold text-green-700 dark:text-green-300">
                        🏕️ Cabañas
                    </h3>
                    <span class="ml-auto text-xs bg-green-100 dark:bg-green-800
                                 text-green-600 dark:text-green-300 rounded-full px-2 py-0.5">
                        {{ $cabana['count'] }} cobros
                    </span>
                </div>
                <div class="space-y-1 text-xs text-gray-500 dark:text-gray-400 mb-3">
                    @if($cabana['efectivo_recibido'] > 0)
                    <div class="flex justify-between">
                        <span>Efectivo recibido</span>
                        <span>Bs. {{ number_format($cabana['efectivo_recibido'], 2) }}</span>
                    </div>
                    <div class="flex justify-between text-orange-500">
                        <span>− Cambios entregados</span>
                        <span>Bs. {{ number_format($cabana['efectivo_cambio'], 2) }}</span>
                    </div>
                    <div class="flex justify-between font-medium text-gray-600 dark:text-gray-300">
                        <span>= Efectivo neto</span>
                        <span>Bs. {{ number_format($cabana['efectivo_neto'], 2) }}</span>
                    </div>
                    @endif
                    @if($cabana['digital_neto'] > 0)
                    <div class="flex justify-between">
                        <span>Pagos digitales</span>
                        <span>Bs. {{ number_format($cabana['digital_neto'], 2) }}</span>
                    </div>
                    @endif
                    @if($cabana_pendiente > 0)
                    <div class="flex justify-between text-yellow-500 pt-1 mt-1
                                border-t border-green-100 dark:border-green-700">
                        <span>⏳ Por cobrar</span>
                        <span>Bs. {{ number_format($cabana_pendiente, 2) }}</span>
                    </div>
                    @endif
                    @if($cabana['count'] === 0 && $cabana_pendiente == 0)
                    <p class="text-gray-400 italic">Sin movimientos en este período</p>
                    @endif
                </div>
                <div class="border-t border-green-200 dark:border-green-700 pt-2">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-medium text-green-600 dark:text-green-300">Ganancia neta</span>
                        <span class="text-lg font-bold text-green-700 dark:text-green-200">
                            Bs. {{ number_format($cabana['neto'], 2) }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- ── Gran Total ───────────────────────────────── --}}
            <div class="bg-gradient-to-br from-emerald-500 to-green-600
                        dark:from-emerald-700 dark:to-green-800
                        rounded-xl p-4 text-white shadow-md">
                <div class="flex items-center gap-2 mb-4">
                    <x-heroicon-o-banknotes class="w-5 h-5 text-white/80" />
                    <h3 class="text-sm font-semibold">Total del Período</h3>
                </div>
                <div class="space-y-1 text-xs text-white/70 mb-4">
                    @if(($cafe['efectivo_recibido'] + $cabana['efectivo_recibido']) > 0)
                    <div class="flex justify-between">
                        <span>Efectivo recibido</span>
                        <span>Bs. {{ number_format($cafe['efectivo_recibido'] + $cabana['efectivo_recibido'], 2) }}</span>
                    </div>
                    <div class="flex justify-between text-orange-200">
                        <span>− Cambios entregados</span>
                        <span>Bs. {{ number_format($cafe['efectivo_cambio'] + $cabana['efectivo_cambio'], 2) }}</span>
                    </div>
                    @endif
                    @if(($cafe['digital_neto'] + $cabana['digital_neto']) > 0)
                    <div class="flex justify-between">
                        <span>Pagos digitales</span>
                        <span>Bs. {{ number_format($cafe['digital_neto'] + $cabana['digital_neto'], 2) }}</span>
                    </div>
                    @endif
                    @if($total_pendiente > 0)
                    <div class="flex justify-between text-yellow-200 pt-1 mt-1 border-t border-white/20">
                        <span>⏳ Por cobrar</span>
                        <span>Bs. {{ number_format($total_pendiente, 2) }}</span>
                    </div>
                    @endif
                </div>
                <div class="border-t border-white/20 pt-3">
                    <p class="text-xs text-white/60 mb-1">💵 Ganancia Neta Real</p>
                    <p class="text-3xl font-bold text-white">
                        Bs. {{ number_format($total_neto, 2) }}
                    </p>
                    <p class="text-xs text-white/50 mt-1">Efectivo neto + Digitales</p>
                </div>
            </div>
        </div>

    </x-filament::section>
</x-filament-widgets::widget>