<?php

namespace App\Filament\Resources\PagoResource\Pages;

use App\Exports\PagosExport;
use App\Filament\Resources\PagoResource;
use App\Filament\Widgets\GananciasDiaWidget;
use App\Models\Pago;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;

class ListPagos extends ListRecords
{
    protected static string $resource = PagoResource::class;

    // Tab activo por defecto: hoy
    protected string $defaultActiveTab = 'hoy';

    public function mount(): void
    {
        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('filtrar_periodo')
                ->label('📅 Período')
                ->color('gray')
                ->form([
                    Select::make('periodo')
                        ->label('Seleccionar período')
                        ->options([
                            'hoy'    => 'Hoy',
                            'semana' => 'Esta semana',
                            'mes'    => 'Este mes',
                            'rango'  => 'Rango personalizado',
                        ])
                        ->default('hoy')
                        ->native(false)
                        ->live(),

                    DatePicker::make('desde')
                        ->label('Desde')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->visible(fn ($get) => $get('periodo') === 'rango')
                        ->required(fn ($get) => $get('periodo') === 'rango'),

                    DatePicker::make('hasta')
                        ->label('Hasta')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->visible(fn ($get) => $get('periodo') === 'rango')
                        ->required(fn ($get) => $get('periodo') === 'rango'),
                ])
                ->action(function (array $data): void {
                    [$desde, $hasta] = match ($data['periodo']) {
                        'hoy'    => [Carbon::today()->toDateString(), Carbon::today()->toDateString()],
                        'semana' => [Carbon::now()->startOfWeek()->toDateString(), Carbon::now()->endOfWeek()->toDateString()],
                        'mes'    => [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->endOfMonth()->toDateString()],
                        'rango'  => [$data['desde'], $data['hasta']],
                        default  => [Carbon::today()->toDateString(), Carbon::today()->toDateString()],
                    };

                    $this->dispatch('actualizar-periodo',
                        periodo: $data['periodo'],
                        desde: $desde,
                        hasta: $hasta,
                    );

                    Notification::make()
                        ->title('Período actualizado')
                        ->success()
                        ->send();
                }),

            Action::make('exportar_excel')
                ->label('📊 Exportar Excel')
                ->color('success')
                ->action(function (): \Symfony\Component\HttpFoundation\BinaryFileResponse {
                    $desde = Carbon::today()->toDateString();
                    $hasta = Carbon::today()->toDateString();
                    $nombre = "pagos_{$desde}_al_{$hasta}.xlsx";
                    return Excel::download(new PagosExport($desde, $hasta), $nombre);
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            GananciasDiaWidget::class,
        ];
    }

    public function getTabs(): array
    {
        return [
            // ── HOY — pestaña principal, todos los pagos del día ──
            'hoy' => Tab::make('Hoy')
                ->icon('heroicon-o-sun')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_pago', now()->toDateString());
                })
                ->badge(
                    Pago::whereDate('fecha_pago', now()->toDateString())->count()
                ),

            // ── COMPLETADOS HOY ────────────────────────────────────
            'completados' => Tab::make('Completados')
                ->icon('heroicon-o-check-circle')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_pago', now()->toDateString())
                                 ->where('estado', 'completado');
                })
                ->badge(
                    Pago::whereDate('fecha_pago', now()->toDateString())
                        ->where('estado', 'completado')
                        ->count()
                )
                ->badgeColor('success'),

            // ── PENDIENTES HOY ─────────────────────────────────────
            'pendientes' => Tab::make('Pendientes')
                ->icon('heroicon-o-clock')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_pago', now()->toDateString())
                                 ->where('estado', 'pendiente');
                })
                ->badge(
                    Pago::whereDate('fecha_pago', now()->toDateString())
                        ->where('estado', 'pendiente')
                        ->count()
                )
                ->badgeColor('warning'),

            // ── HISTORIAL — todos los días sin filtro de fecha ─────
            'historial' => Tab::make('Historial')
                ->icon('heroicon-o-archive-box')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query;
                })
                ->badge(Pago::count())
                ->badgeColor('gray'),
        ];
    }
}