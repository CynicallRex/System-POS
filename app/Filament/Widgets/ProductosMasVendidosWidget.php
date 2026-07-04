<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ProductosMasVendidosWidget extends ChartWidget
{
    protected static ?string $heading = '🛒 Top 5 Productos Más Vendidos';
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 'half';

    protected function getData(): array
    {
        $top = DB::table('detalle_pedidos')
            ->join('productos', 'detalle_pedidos.producto_id', '=', 'productos.id')
            ->select(
                'productos.nombre',
                DB::raw('SUM(detalle_pedidos.cantidad) as total_vendido'),
                DB::raw('SUM(detalle_pedidos.subtotal) as total_revenue')
            )
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('total_vendido')
            ->limit(5)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Unidades vendidas',
                    'data'  => $top->pluck('total_vendido')->toArray(),
                    'backgroundColor' => [
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(245, 158, 11, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(139, 92, 246, 0.8)',
                    ],
                ],
            ],
            'labels' => $top->pluck('nombre')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}