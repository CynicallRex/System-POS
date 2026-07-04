<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-center gap-2 mb-4">
            <x-heroicon-o-identification class="w-5 h-5 text-purple-500" />
            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200">
                👷 Top Empleados — {{ $mes }}
            </h2>
        </div>

        @if($empleados->isEmpty())
            <p class="text-sm text-gray-400 italic">Sin datos este mes.</p>
        @else
            <div class="space-y-3">
                @foreach($empleados as $index => $emp)
                <div class="flex items-center gap-3">
                    {{-- Posición --}}
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold
                        {{ $index === 0 ? 'bg-yellow-400 text-yellow-900' :
                           ($index === 1 ? 'bg-gray-300 text-gray-700' :
                           ($index === 2 ? 'bg-amber-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-500')) }}">
                        {{ $index + 1 }}
                    </span>

                    {{-- Nombre --}}
                    <span class="flex-1 text-sm text-gray-700 dark:text-gray-200 truncate">
                        {{ $emp->nombre_completo }}
                    </span>

                    {{-- Stats --}}
                    <div class="flex items-center gap-2 text-xs">
                        @if($emp->total_pedidos > 0)
                        <span class="bg-blue-100 dark:bg-blue-900 text-blue-700
                                     dark:text-blue-300 rounded-full px-2 py-0.5">
                            🛒 {{ $emp->total_pedidos }}
                        </span>
                        @endif
                        @if($emp->total_reservas > 0)
                        <span class="bg-green-100 dark:bg-green-900 text-green-700
                                     dark:text-green-300 rounded-full px-2 py-0.5">
                            🏕️ {{ $emp->total_reservas }}
                        </span>
                        @endif
                        <span class="font-bold text-gray-600 dark:text-gray-300">
                            = {{ $emp->total_atenciones }}
                        </span>
                    </div>
                </div>
                @endforeach
            </div>

            <p class="text-xs text-gray-400 mt-3">🛒 Pedidos · 🏕️ Reservas · Total atenciones</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>