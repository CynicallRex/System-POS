<?php
namespace App\Filament\Resources\PromocionResource\Pages;
use App\Filament\Resources\PromocionResource;
use App\Models\Promocion;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;
class ViewPromocion extends ViewRecord
{
    protected static string $resource = PromocionResource::class;
    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Detalles')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('nombre')->label('Nombre'),
                        TextEntry::make('aplica_a')->label('Aplica a')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'productos' => 'info', 'cabañas' => 'success', 'ambos' => 'warning', default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string =>
                                Promocion::tiposAplica()[$state] ?? $state
                            ),
                        TextEntry::make('vigencia_estado')->label('Estado')
                            ->getStateUsing(fn (Promocion $record): string =>
                                $record->estaVigente() ? '✅ Vigente' : '❌ No vigente'
                            ),
                    ]),
                    Grid::make(2)->schema([
                        TextEntry::make('descuento_descripcion')
                            ->label('Descuento')
                            ->getStateUsing(fn (Promocion $record): string =>
                                $record->descripcion_descuento
                            )
                            ->badge()->color('danger'),
                        IconEntry::make('es_activa')->label('Activa')->boolean(),
                    ]),
                    Grid::make(2)->schema([
                        TextEntry::make('fecha_inicio')->label('Fecha Inicio')
                            ->date('d/m/Y')->placeholder('Sin límite'),
                        TextEntry::make('fecha_fin')->label('Fecha Fin')
                            ->date('d/m/Y')->placeholder('Sin límite'),
                    ]),
                    TextEntry::make('descripcion')->label('Descripción')
                        ->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }
}