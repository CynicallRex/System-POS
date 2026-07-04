<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class EmpleadosDesempenoWidget extends Widget
{
    protected static string $view = 'filament.widgets.empleados-desempeno';
    protected static ?int $sort   = 5;
    protected int|string|array $columnSpan = 'half';
    protected static ?string $pollingInterval = '60s';

    public function getViewData(): array
    {
        $mesActual = Carbon::now()->startOfMonth();

        $empleados = DB::table('empleados')
            ->leftJoin('pedidos', function ($join) use ($mesActual) {
                $join->on('empleados.id', '=', 'pedidos.empleado_id')
                    ->where('pedidos.fecha_pedido', '>=', $mesActual)
                    ->whereNull('pedidos.deleted_at');
            })
            ->leftJoin('reservas', function ($join) use ($mesActual) {
                $join->on('empleados.id', '=', 'reservas.empleado_id')
                    ->where('reservas.created_at', '>=', $mesActual)
                    ->whereNull('reservas.deleted_at');
            })
            ->where('empleados.activo', true)
            ->whereNull('empleados.deleted_at')
            ->select(
                'empleados.nombre_completo',
                DB::raw('COUNT(DISTINCT pedidos.id) as total_pedidos'),
                DB::raw('COUNT(DISTINCT reservas.id) as total_reservas'),
                DB::raw('COUNT(DISTINCT pedidos.id) + COUNT(DISTINCT reservas.id) as total_atenciones')
            )
            ->groupBy('empleados.id', 'empleados.nombre_completo')
            ->orderByDesc('total_atenciones')
            ->limit(5)
            ->get();

        return [
            'empleados'  => $empleados,
            'mes'        => Carbon::now()->translatedFormat('F Y'),
        ];
    }
}