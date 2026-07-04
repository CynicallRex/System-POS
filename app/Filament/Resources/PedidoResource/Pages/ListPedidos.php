<?php

namespace App\Filament\Resources\PedidoResource\Pages;

use App\Filament\Resources\PedidoResource;
use App\Models\Pedido;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPedidos extends ListRecords
{
    protected static string $resource = PedidoResource::class;

    protected string $defaultActiveTab = 'hoy';

                                protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuevo Pedido'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_pedido', now()->toDateString());
                })
                ->badge(Pedido::whereDate('fecha_pedido', now()->toDateString())->count()),

            'pendientes' => Tab::make('Pendientes')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_pedido', now()->toDateString())
                                 ->where('estado', 'pendiente');
                })
                ->badge(
                    Pedido::whereDate('fecha_pedido', now()->toDateString())
                          ->where('estado', 'pendiente')
                          ->count()
                )
                ->badgeColor('warning'),

            'pagados' => Tab::make('Pagados')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query->whereDate('fecha_pedido', now()->toDateString())
                                 ->where('estado', 'pagado');
                })
                ->badge(
                    Pedido::whereDate('fecha_pedido', now()->toDateString())
                          ->where('estado', 'pagado')
                          ->count()
                )
                ->badgeColor('success'),

            'historial' => Tab::make('Historial')
                ->modifyQueryUsing(function (Builder $query) {
                    return $query; // sin filtro de fecha — muestra todo
                })
                ->badge(Pedido::count())
                ->badgeColor('gray'),
        ];
    }
}