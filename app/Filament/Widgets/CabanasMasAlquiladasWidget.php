<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class CabanasMasAlquiladasWidget extends ChartWidget
{
    protected static ?string $heading = '🏕️ Cabañas Más Alquiladas';
    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 'half';

    protected function getData(): array
    {
        $top = DB::table('reservas')
            ->join('cabanas', 'reservas.cabana_id', '=', 'cabanas.id')
            ->select(
                'cabanas.nombre',
                DB::raw('COUNT(*) as total_reservas'),
                DB::raw('SUM(DATEDIFF(reservas.check_out, reservas.check_in)) as total_noches')
            )
            ->whereIn('reservas.estado', ['confirmada', 'completada'])
            ->whereNull('reservas.deleted_at')
            ->groupBy('cabanas.id', 'cabanas.nombre')
            ->orderByDesc('total_reservas')
            ->limit(5)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Total reservas',
                    'data'  => $top->pluck('total_reservas')->toArray(),
                    'backgroundColor' => [
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(139, 92, 246, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                    ],
                ],
            ],
            'labels' => $top->pluck('nombre')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}