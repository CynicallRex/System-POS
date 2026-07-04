<?php

namespace App\Filament\Resources\CajaResource\Pages;

use App\Filament\Resources\CajaResource;
use App\Models\Caja;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListCajas extends ListRecords
{
    protected static string $resource = CajaResource::class;

    // Tab 'hoy' activo por defecto — misma regla aprendida:
    // now() siempre dentro de la closure, nunca variable externa
    protected string $defaultActiveTab = 'hoy';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Abrir Caja'),
        ];
    }

    public function getTabs(): array
    {
        return [
            // Hoy: todas las cajas de hoy (abierta, en_cierre, cerrada)
            'hoy' => Tab::make('Hoy')
                ->icon('heroicon-o-sun')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_apertura', now()->toDateString());
                })
                ->badge(Caja::whereDate('fecha_apertura', now()->toDateString())->count()),

            // Solo cajas abiertas hoy — acceso rápido del cajero
            'abiertas' => Tab::make('Abierta')
                ->icon('heroicon-o-lock-open')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_apertura', now()->toDateString())
                                 ->where('estado', Caja::ESTADO_ABIERTA);
                })
                ->badge(
                    Caja::whereDate('fecha_apertura', now()->toDateString())
                        ->where('estado', Caja::ESTADO_ABIERTA)
                        ->count()
                )
                ->badgeColor('success'),

            // Cajas en proceso de cierre (20:00–20:01)
            'en_cierre' => Tab::make('En cierre')
                ->icon('heroicon-o-clock')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->where('estado', Caja::ESTADO_EN_CIERRE);
                })
                ->badge(Caja::where('estado', Caja::ESTADO_EN_CIERRE)->count())
                ->badgeColor('warning'),

            // Historial completo — todos los días
            'historial' => Tab::make('Historial')
                ->icon('heroicon-o-archive-box')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query;
                })
                ->badge(Caja::count())
                ->badgeColor('gray'),
        ];
    }
}