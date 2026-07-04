<?php
namespace App\Filament\Resources\ClienteResource\Pages;
use App\Filament\Resources\ClienteResource;
use App\Models\Cliente;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
class ListClientes extends ListRecords
{
    protected static string $resource = ClienteResource::class;
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nuevo Cliente')];
    }
    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos')
                ->badge(Cliente::withTrashed()->count()),
            'activos' => Tab::make('Activos')
                ->modifyQueryUsing(fn (Builder $q) => $q->whereNull('deleted_at'))
                ->badge(Cliente::count())
                ->badgeColor('success'),
            'con_puntos' => Tab::make('Con Puntos')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('puntos_fidelidad', '>', 0))
                ->badge(Cliente::where('puntos_fidelidad', '>', 0)->count())
                ->badgeColor('warning'),
            'eliminados' => Tab::make('Eliminados')
                ->modifyQueryUsing(fn (Builder $q) => $q->onlyTrashed())
                ->badge(Cliente::onlyTrashed()->count())
                ->badgeColor('gray'),
        ];
    }
}