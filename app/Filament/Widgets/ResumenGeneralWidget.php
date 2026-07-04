<?php

namespace App\Filament\Widgets;

use App\Models\Cabana;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Reserva;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ResumenGeneralWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $hoy = Carbon::today();

        // Pedidos del día
        $pedidosHoy     = Pedido::whereDate('fecha_pedido', $hoy)->count();
        $pedidosPagados = Pedido::whereDate('fecha_pedido', $hoy)->where('estado', 'pagado')->count();

        // Reservas activas
        $reservasActivas = Reserva::whereIn('estado', ['pendiente', 'confirmada'])->count();
        $cabanaLibres    = Cabana::where('estado_actual', 'disponible')->count();

        // Clientes totales
        $clientesTotales = Cliente::count();
        $clientesNuevosHoy = Cliente::whereDate('created_at', $hoy)->count();

        // Stock crítico
        $stockCritico = Producto::where('es_activo', true)
            ->where('stock_actual', '<=', 5)
            ->count();

        return [
            Stat::make('Pedidos Hoy', $pedidosHoy)
                ->description("{$pedidosPagados} pagados")
                ->descriptionIcon('heroicon-o-shopping-cart')
                ->color('info'),

            Stat::make('Reservas Activas', $reservasActivas)
                ->description("{$cabanaLibres} cabañas disponibles")
                ->descriptionIcon('heroicon-o-home')
                ->color('success'),

            Stat::make('Clientes Registrados', $clientesTotales)
                ->description($clientesNuevosHoy > 0 ? "+{$clientesNuevosHoy} hoy" : 'Sin nuevos hoy')
                ->descriptionIcon('heroicon-o-users')
                ->color('warning'),

            Stat::make('Productos Stock Crítico', $stockCritico)
                ->description('Stock ≤ 5 unidades')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color($stockCritico > 0 ? 'danger' : 'success'),
        ];
    }
}