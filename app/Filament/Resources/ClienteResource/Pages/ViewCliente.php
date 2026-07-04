<?php
namespace App\Filament\Resources\ClienteResource\Pages;
use App\Filament\Resources\ClienteResource;
use App\Models\Cliente;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;
class ViewCliente extends ViewRecord
{
    protected static string $resource = ClienteResource::class;
    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Datos Personales')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('nombre_completo')->label('Nombre Completo'),
                        TextEntry::make('email')->label('Email')->placeholder('—')
                            ->copyable()->copyMessage('Email copiado'),
                        TextEntry::make('telefono')->label('Teléfono')->placeholder('—'),
                        TextEntry::make('puntos_fidelidad')
                            ->label('Puntos de Fidelidad')
                            ->badge()
                            ->color(fn (int $state): string => match (true) {
                                $state >= 100 => 'success',
                                $state >= 50  => 'warning',
                                $state > 0    => 'info',
                                default       => 'gray',
                            })
                            ->suffix(' pts'),
                    ]),
                    TextEntry::make('direccion')->label('Dirección')
                        ->placeholder('Sin dirección registrada')
                        ->columnSpanFull(),
                ]),
            Section::make('Actividad')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('reservas_count')
                            ->label('Total Reservas')
                            ->getStateUsing(fn (Cliente $record): int =>
                                $record->reservas()->count()
                            )
                            ->suffix(' reservas'),
                        TextEntry::make('created_at')
                            ->label('Cliente desde')
                            ->date('d/m/Y'),
                        TextEntry::make('updated_at')
                            ->label('Última actualización')
                            ->dateTime('d/m/Y H:i'),
                    ]),
                ]),
        ]);
    }
}