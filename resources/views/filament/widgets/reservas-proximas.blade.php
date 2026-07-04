<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-center gap-2 mb-4">
            <x-heroicon-o-calendar-days class="w-5 h-5 text-green-500" />
            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200">
                📅 Próximas Reservas
            </h2>
        </div>

        @if($reservas->isEmpty())
            <p class="text-sm text-gray-400 italic">No hay reservas próximas.</p>
        @else
            <div class="space-y-3">
                @foreach($reservas as $reserva)
                <div class="flex items-start gap-3 p-2 rounded-lg
                            bg-gray-50 dark:bg-gray-800/50">
                    {{-- Estado --}}
                    <span class="mt-0.5 w-2 h-2 rounded-full flex-shrink-0
                        {{ $reserva->estado === 'confirmada' ? 'bg-green-400' : 'bg-yellow-400' }}">
                    </span>

                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-200 truncate">
                            {{ $reserva->cabana->nombre }}
                        </p>
                        <p class="text-xs text-gray-500 truncate">
                            {{ $reserva->cliente?->nombre_completo ?? 'Sin cliente' }}
                        </p>
                    </div>

                    <div class="text-right flex-shrink-0">
                        <p class="text-xs font-medium text-gray-600 dark:text-gray-300">
                            {{ \Carbon\Carbon::parse($reserva->check_in)->format('d/m') }}
                            →
                            {{ \Carbon\Carbon::parse($reserva->check_out)->format('d/m') }}
                        </p>
                        <p class="text-xs text-gray-400">
                            {{ \Carbon\Carbon::parse($reserva->check_in)->diffInDays($reserva->check_out) }} noches
                        </p>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>