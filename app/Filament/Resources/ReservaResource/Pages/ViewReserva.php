<?php
namespace App\Filament\Resources\ReservaResource\Pages;
use App\Filament\Resources\ReservaResource;
use App\Models\Reserva;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;
class ViewReserva extends ViewRecord
{
    protected static string $resource = ReservaResource::class;
    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Cabaña y Cliente')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('cabana.nombre')->label('Cabaña'),
                        TextEntry::make('cliente.nombre_completo')->label('Cliente'),
                        TextEntry::make('empleado.nombre_completo')
                            ->label('Atendido por')
                            ->placeholder('—'),
                    ]),
                ]),
            Section::make('Fechas y Estadía')
                ->schema([
                    Grid::make(4)->schema([
                        TextEntry::make('check_in')
                            ->label('Check-in')
                            ->date('d/m/Y'),
                        TextEntry::make('check_out')
                            ->label('Check-out')
                            ->date('d/m/Y'),
                        TextEntry::make('noches')
                            ->label('Noches')
                            ->getStateUsing(fn (Reserva $record): string =>
                                $record->noches . ' noches'
                            ),
                        TextEntry::make('num_huespedes')
                            ->label('Huéspedes')
                            ->suffix(' personas'),
                    ]),
                ]),
            Section::make('Cobro y Estado')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('total')
                            ->label('Total')
                            ->money('BOB')
                            ->weight('bold')
                            ->color('success'),
                        TextEntry::make('estado')
                            ->label('Estado')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'pendiente'  => 'warning',
                                'confirmada' => 'success',
                                'cancelada'  => 'danger',
                                'completada' => 'info',
                                default      => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string =>
                                Reserva::estados()[$state] ?? $state
                            ),
                        TextEntry::make('created_at')
                            ->label('Registrada el')
                            ->dateTime('d/m/Y H:i'),
                    ]),
                ]),
            Section::make('Notas')
                ->schema([
                    TextEntry::make('notas')
                        ->label('')
                        ->placeholder('Sin notas')
                        ->columnSpanFull(),
                ])
                ->collapsible(),
        ]);
    }
}