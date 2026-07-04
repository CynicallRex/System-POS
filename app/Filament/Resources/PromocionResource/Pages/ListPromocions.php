<?php
namespace App\Filament\Resources\PromocionResource\Pages;
use App\Filament\Resources\PromocionResource;
use App\Models\Promocion;
use Filament\Actions\CreateAction;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
class ListPromociones extends ListRecords
{
    protected static string $resource = PromocionResource::class;
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva Promoción')];
    }
    public function getTabs(): array
    {
        return [
            'todas' => Tab::make('Todas')->badge(Promocion::count()),
            'vigentes' => Tab::make('Vigentes')
                ->modifyQueryUsing(fn (Builder $q) =>
                    $q->where('es_activa', true)
                      ->where(fn ($q2) => $q2->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', Carbon::today()))
                      ->where(fn ($q2) => $q2->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', Carbon::today()))
                )
                ->badge(Promocion::activas()->count())
                ->badgeColor('success'),
            'vencidas' => Tab::make('Vencidas')
                ->modifyQueryUsing(fn (Builder $q) =>
                    $q->where('fecha_fin', '<', Carbon::today())
                )
                ->badgeColor('gray'),
            'inactivas' => Tab::make('Inactivas')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('es_activa', false))
                ->badge(Promocion::where('es_activa', false)->count())
                ->badgeColor('danger'),
        ];
    }
}