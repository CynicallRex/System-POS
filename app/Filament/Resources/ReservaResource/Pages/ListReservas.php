<?php
namespace App\Filament\Resources\ReservaResource\Pages;
use App\Filament\Resources\ReservaResource;
use App\Models\Reserva;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
class ListReservas extends ListRecords
{
    protected static string $resource = ReservaResource::class;
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva Reserva')];
    }
    public function getTabs(): array
    {
        return [
            'todas' => Tab::make('Todas')
                ->badge(Reserva::withTrashed()->count()),
            'pendientes' => Tab::make('Pendientes')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'pendiente'))
                ->badge(Reserva::where('estado', 'pendiente')->count())
                ->badgeColor('warning'),
            'confirmadas' => Tab::make('Confirmadas')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'confirmada'))
                ->badge(Reserva::where('estado', 'confirmada')->count())
                ->badgeColor('success'),
            'completadas' => Tab::make('Completadas')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'completada'))
                ->badge(Reserva::where('estado', 'completada')->count())
                ->badgeColor('info'),
            'canceladas' => Tab::make('Canceladas')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado', 'cancelada'))
                ->badge(Reserva::where('estado', 'cancelada')->count())
                ->badgeColor('danger'),
        ];
    }
}