<?php

namespace App\Filament\Widgets;

use App\Models\Pago;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class VentasSemanaWidget extends ChartWidget
{
    protected static ?string $heading = '📈 Ganancias Netas — Últimos 7 días';
    protected static ?int $sort = 2;
    protected static ?string $pollingInterval = '60s';
    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $dias   = collect();
        $labels = [];
        $cafe   = [];
        $cabana = [];

        for ($i = 6; $i >= 0; $i--) {
            $fecha = Carbon::today()->subDays($i);
            $labels[] = $fecha->translatedFormat('D d/m');

            // Cafetería: pagos completados de pedidos ese día
            $pagosCafe = Pago::whereDate('fecha_pago', $fecha)
                ->where('estado', 'completado')
                ->whereNotNull('pedido_id')
                ->get();

            $netoCafe = $pagosCafe->sum(fn ($p) =>
                $p->metodo === 'efectivo'
                    ? floatval($p->monto_recibido) - floatval($p->cambio)
                    : floatval($p->monto)
            );

            // Cabañas: pagos completados de reservas ese día
            $pagosCabana = Pago::whereDate('fecha_pago', $fecha)
                ->where('estado', 'completado')
                ->whereNotNull('reserva_id')
                ->get();

            $netoCabana = $pagosCabana->sum(fn ($p) =>
                $p->metodo === 'efectivo'
                    ? floatval($p->monto_recibido) - floatval($p->cambio)
                    : floatval($p->monto)
            );

            $cafe[]   = round($netoCafe, 2);
            $cabana[] = round($netoCabana, 2);
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Cafetería (Bs.)',
                    'data'            => $cafe,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.2)',
                    'borderColor'     => 'rgba(59, 130, 246, 1)',
                    'borderWidth'     => 2,
                    'fill'            => true,
                    'tension'         => 0.4,
                ],
                [
                    'label'           => 'Cabañas (Bs.)',
                    'data'            => $cabana,
                    'backgroundColor' => 'rgba(16, 185, 129, 0.2)',
                    'borderColor'     => 'rgba(16, 185, 129, 1)',
                    'borderWidth'     => 2,
                    'fill'            => true,
                    'tension'         => 0.4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}