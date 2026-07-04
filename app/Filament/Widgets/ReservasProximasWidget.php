<?php

namespace App\Filament\Widgets;

use App\Models\Reserva;
use Carbon\Carbon;
use Filament\Widgets\Widget;

class ReservasProximasWidget extends Widget
{
    protected static string $view = 'filament.widgets.reservas-proximas';
    protected static ?int $sort   = 6;
    protected int|string|array $columnSpan = 'half';
    protected static ?string $pollingInterval = '60s';

    public function getViewData(): array
    {
        $reservas = Reserva::with(['cabana', 'cliente'])
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->where('check_in', '>=', Carbon::today())
            ->orderBy('check_in')
            ->limit(5)
            ->get();

        return ['reservas' => $reservas];
    }
}