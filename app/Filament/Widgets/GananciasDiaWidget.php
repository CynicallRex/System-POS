<?php

namespace App\Filament\Widgets;

use App\Models\Pago;
use Carbon\Carbon;
use Filament\Widgets\Widget;

class GananciasDiaWidget extends Widget
{
    protected static string $view = 'filament.widgets.ganancias-dia';
    protected static ?string $pollingInterval = '30s';
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 1;

    // Período seleccionado — se actualiza desde ListPagos
    public string $periodo = 'hoy';
    public ?string $desde  = null;
    public ?string $hasta  = null;

    public function mount(): void
    {
        $this->desde = Carbon::today()->toDateString();
        $this->hasta = Carbon::today()->toDateString();
    }

    // Recibir período desde el filtro
    public function actualizarPeriodo(string $periodo, ?string $desde = null, ?string $hasta = null): void
    {
        $this->periodo = $periodo;

        match ($periodo) {
            'hoy'    => [$this->desde, $this->hasta] = [Carbon::today()->toDateString(), Carbon::today()->toDateString()],
            'semana' => [$this->desde, $this->hasta] = [Carbon::now()->startOfWeek()->toDateString(), Carbon::now()->endOfWeek()->toDateString()],
            'mes'    => [$this->desde, $this->hasta] = [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->endOfMonth()->toDateString()],
            'rango'  => [$this->desde, $this->hasta] = [$desde, $hasta],
            default  => null,
        };
    }

    public function getViewData(): array
    {
        $desde = $this->desde ?? Carbon::today()->toDateString();
        $hasta = $this->hasta ?? Carbon::today()->toDateString();

        $calcularGanancia = function ($pagos): array {
            $efectivo = $pagos->where('metodo', 'efectivo');
            $digital  = $pagos->where('metodo', '!=', 'efectivo');

            $efectivoRecibido = $efectivo->sum('monto_recibido');
            $efectivoCambio   = $efectivo->sum('cambio');
            $efectivoNeto     = $efectivoRecibido - $efectivoCambio;
            $digitalNeto      = $digital->sum('monto');

            return [
                'neto'              => $efectivoNeto + $digitalNeto,
                'efectivo_recibido' => $efectivoRecibido,
                'efectivo_cambio'   => $efectivoCambio,
                'efectivo_neto'     => $efectivoNeto,
                'digital_neto'      => $digitalNeto,
                'count'             => $pagos->count(),
            ];
        };

        $completados = Pago::whereBetween(\DB::raw('DATE(fecha_pago)'), [$desde, $hasta])
            ->where('estado', 'completado')
            ->get();

        $pendientes = Pago::whereBetween(\DB::raw('DATE(fecha_pago)'), [$desde, $hasta])
            ->where('estado', 'pendiente')
            ->get();

        $cafeData   = $calcularGanancia($completados->whereNotNull('pedido_id'));
        $cabanaData = $calcularGanancia($completados->whereNotNull('reserva_id'));

        $pendienteCafe   = $pendientes->whereNotNull('pedido_id')->sum('monto');
        $pendienteCabana = $pendientes->whereNotNull('reserva_id')->sum('monto');

        // Etiqueta del período
        $etiqueta = match ($this->periodo) {
            'hoy'    => 'Hoy — ' . Carbon::today()->translatedFormat('d \d\e F'),
            'semana' => 'Esta semana — ' . Carbon::now()->startOfWeek()->format('d/m') . ' al ' . Carbon::now()->endOfWeek()->format('d/m'),
            'mes'    => 'Este mes — ' . Carbon::now()->translatedFormat('F Y'),
            'rango'  => "Del {$desde} al {$hasta}",
            default  => $desde,
        };

        return [
            'etiqueta'         => $etiqueta,
            'cafe'             => $cafeData,
            'cafe_pendiente'   => $pendienteCafe,
            'cabana'           => $cabanaData,
            'cabana_pendiente' => $pendienteCabana,
            'total_neto'       => $cafeData['neto'] + $cabanaData['neto'],
            'total_pendiente'  => $pendienteCafe + $pendienteCabana,
            'desde'            => $desde,
            'hasta'            => $hasta,
        ];
    }
}