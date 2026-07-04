<?php

namespace App\Filament\Resources\PromocionResource\RelationManagers;

use App\Models\Cabana;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\AttachAction;
use Filament\Tables\Actions\DetachAction;
use Filament\Tables\Actions\DetachBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CabanasRelationManager extends RelationManager
{
    protected static string  $relationship = 'cabanas';
    protected static ?string $title        = 'Cabañas con esta Promoción';
    protected static ?string $modelLabel   = 'Cabaña';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->columns([
                TextColumn::make('nombre')->label('Cabaña')->searchable(),
                TextColumn::make('precio_noche')->label('Precio Original/Noche')->money('BOB'),
                TextColumn::make('precio_con_descuento')
                    ->label('Precio con Descuento')
                    ->getStateUsing(fn (Cabana $record): string =>
                        'Bs. ' . number_format(
                            $this->ownerRecord->aplicarA(floatval($record->precio_noche)), 2
                        )
                    )
                    ->color('success'),
                TextColumn::make('estado_actual')->label('Estado')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'disponible'        => 'success',
                        'mantenimiento'     => 'warning',
                        'fuera_de_servicio' => 'danger',
                        default             => 'gray',
                    }),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Agregar Cabaña')
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn ($query) =>
                        $query->orderBy('nombre')
                    ),
            ])
            ->actions([
                DetachAction::make()->label('Quitar'),
            ])
            ->bulkActions([
                DetachBulkAction::make()->label('Quitar seleccionadas'),
            ]);
    }
}