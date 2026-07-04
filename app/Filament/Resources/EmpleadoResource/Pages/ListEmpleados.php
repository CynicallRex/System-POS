<?php
namespace App\Filament\Resources\EmpleadoResource\Pages;
use App\Filament\Resources\EmpleadoResource;
use App\Models\Empleado;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
class ListEmpleados extends ListRecords
{
    protected static string $resource = EmpleadoResource::class;
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nuevo Empleado')];
    }
    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos')
                ->badge(Empleado::withTrashed()->count()),
            'activos' => Tab::make('Activos')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('activo', true))
                ->badge(Empleado::where('activo', true)->count())
                ->badgeColor('success'),
            'inactivos' => Tab::make('Inactivos')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('activo', false))
                ->badge(Empleado::where('activo', false)->count())
                ->badgeColor('gray'),
        ];
    }
}