<?php
namespace App\Filament\Resources\CabanaResource\Pages;
use App\Filament\Resources\CabanaResource;
use App\Models\Cabana;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
class ListCabanas extends ListRecords
{
    protected static string $resource = CabanaResource::class;
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva Cabaña')];
    }
    public function getTabs(): array
    {
        return [
            'todas' => Tab::make('Todas')
                ->badge(Cabana::withTrashed()->count()),
            'disponibles' => Tab::make('Disponibles')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado_actual', 'disponible'))
                ->badge(Cabana::where('estado_actual', 'disponible')->count())
                ->badgeColor('success'),
            'mantenimiento' => Tab::make('Mantenimiento')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado_actual', 'mantenimiento'))
                ->badge(Cabana::where('estado_actual', 'mantenimiento')->count())
                ->badgeColor('warning'),
            'fuera_servicio' => Tab::make('Fuera de Servicio')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('estado_actual', 'fuera_de_servicio'))
                ->badge(Cabana::where('estado_actual', 'fuera_de_servicio')->count())
                ->badgeColor('danger'),
            'eliminadas' => Tab::make('Eliminadas')
                ->modifyQueryUsing(fn (Builder $q) => $q->onlyTrashed())
                ->badge(Cabana::onlyTrashed()->count())
                ->badgeColor('gray'),
        ];
    }
}