<?php
namespace App\Filament\Resources\CajaResource\Pages;
use App\Filament\Resources\CajaResource;
use App\Models\Caja;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;
class ViewCaja extends ViewRecord
{
    protected static string $resource = CajaResource::class;
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('cerrar')
                ->label('Cerrar Caja')
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('¿Cerrar esta caja?')
                ->modalDescription('Se registrará el cierre con la hora actual.')
                ->visible(fn (): bool => $this->record->estado === 'abierta')
                ->action(function (): void {
                    $saldoEsperado = $this->record->saldo_esperado;
                    $this->record->update([
                        'estado'       => Caja::ESTADO_CERRADA,
                        'fecha_cierre' => now(),
                        'diferencia'   => $this->record->monto_final
                            ? floatval($this->record->monto_final) - $saldoEsperado
                            : null,
                    ]);
                    $this->refreshFormData(['estado', 'fecha_cierre', 'diferencia']);
                }),
        ];
    }
    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Información de la Caja')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('empleado.nombre_completo')->label('Responsable'),
                        TextEntry::make('estado')->label('Estado')
                            ->badge()
                            ->color(fn (string $state) => $state === 'abierta' ? 'success' : 'gray')
                            ->formatStateUsing(fn (string $state) => Caja::estados()[$state] ?? $state),
                        TextEntry::make('fecha_apertura')->label('Apertura')->dateTime('d/m/Y H:i'),
                    ]),
                    Grid::make(3)->schema([
                        TextEntry::make('monto_inicial')->label('Monto Inicial')->money('BOB'),
                        TextEntry::make('monto_final')->label('Monto Final')->money('BOB')->placeholder('—'),
                        TextEntry::make('diferencia')->label('Diferencia')->money('BOB')->placeholder('—')
                            ->color(fn (?string $state): string => match (true) {
                                $state === null       => 'gray',
                                floatval($state) < 0  => 'danger',
                                floatval($state) > 0  => 'warning',
                                default               => 'success',
                            }),
                    ]),
                ]),
            Section::make('Resumen')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('total_ingresos')
                            ->label('Total Ingresos')
                            ->getStateUsing(fn (Caja $record): string =>
                                'Bs. ' . number_format($record->total_ingresos, 2)
                            )
                            ->color('success'),
                        TextEntry::make('total_egresos')
                            ->label('Total Egresos')
                            ->getStateUsing(fn (Caja $record): string =>
                                'Bs. ' . number_format($record->total_egresos, 2)
                            )
                            ->color('danger'),
                        TextEntry::make('saldo_esperado')
                            ->label('Saldo Esperado')
                            ->getStateUsing(fn (Caja $record): string =>
                                'Bs. ' . number_format($record->saldo_esperado, 2)
                            )
                            ->weight('bold'),
                    ]),
                ]),
        ]);
    }
}