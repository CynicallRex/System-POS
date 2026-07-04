<?php
namespace App\Filament\Resources\EmpleadoResource\Pages;
use App\Filament\Resources\EmpleadoResource;
use App\Models\Empleado;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;
class ViewEmpleado extends ViewRecord
{
    protected static string $resource = EmpleadoResource::class;
    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Section::make('Datos del Empleado')
                ->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('nombre_completo')->label('Nombre Completo'),
                        TextEntry::make('email')->label('Email')
                            ->placeholder('—')->copyable()->copyMessage('Email copiado'),
                    ]),
                    Grid::make(3)->schema([
                        IconEntry::make('activo')->label('Estado')->boolean(),
                        TextEntry::make('reservas_count')
                            ->label('Reservas atendidas')
                            ->getStateUsing(fn (Empleado $record): int =>
                                $record->reservas()->count()
                            )
                            ->suffix(' reservas'),
                        TextEntry::make('created_at')
                            ->label('Registrado')
                            ->date('d/m/Y'),
                    ]),
                ]),
        ]);
    }
}