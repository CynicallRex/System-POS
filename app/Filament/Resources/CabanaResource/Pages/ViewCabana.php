<?php

namespace App\Filament\Resources\CabanaResource\Pages;

use App\Filament\Resources\CabanaResource;
use App\Models\CabanaImagen;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewCabana extends ViewRecord
{
    protected static string $resource = CabanaResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([

            // ── Datos principales ──────────────────────────────────
            Section::make('Información General')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('nombre')
                            ->label('Nombre')
                            ->weight('bold')
                            ->size('lg'),

                        TextEntry::make('estado_actual')
                            ->label('Estado')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'disponible'        => 'success',
                                'mantenimiento'     => 'warning',
                                'fuera_de_servicio' => 'danger',
                                default             => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => match ($state) {
                                'disponible'        => 'Disponible',
                                'mantenimiento'     => 'Mantenimiento',
                                'fuera_de_servicio' => 'Fuera de Servicio',
                                default             => $state,
                            }),

                        TextEntry::make('precio_noche')
                            ->label('Precio por Noche')
                            ->money('BOB')
                            ->weight('bold')
                            ->color('success'),
                    ]),

                    Grid::make(3)->schema([
                        TextEntry::make('capacidad')
                            ->label('Capacidad')
                            ->suffix(' personas'),

                        TextEntry::make('num_cuartos')
                            ->label('Cuartos')
                            ->suffix(' cuartos'),

                        TextEntry::make('num_banos')
                            ->label('Baños')
                            ->suffix(' baños'),
                    ]),

                    TextEntry::make('descripcion')
                        ->label('Descripción')
                        ->columnSpanFull()
                        ->placeholder('Sin descripción'),

                    TextEntry::make('amenities')
                        ->label('Amenities / Servicios')
                        ->columnSpanFull()
                        ->placeholder('Sin amenities registrados'),
                ]),

            // ── Galería de fotos ───────────────────────────────────
            Section::make('📷 Galería de Fotos')
                ->schema([
                    ViewEntry::make('id')
                        ->label('')
                        ->view('filament.resources.cabana.galeria')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}