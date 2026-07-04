<?php

namespace App\Filament\Resources\CajaResource\RelationManagers;

use App\Models\MovimientoCaja;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MovimientosRelationManager extends RelationManager
{
    protected static string  $relationship = 'movimientos';
    protected static ?string $title        = 'Movimientos de Caja';
    protected static ?string $modelLabel   = 'Movimiento';

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('tipo')
                ->label('Tipo')
                ->options(MovimientoCaja::tipos())
                ->required()
                ->native(false),

            Select::make('origen')
                ->label('Origen')
                ->options(MovimientoCaja::origenes())
                ->required()
                ->native(false),

            TextInput::make('monto')
                ->label('Monto')
                ->numeric()
                ->required()
                ->minValue(0.01)
                ->prefix('Bs.'),

            Textarea::make('descripcion')
                ->label('Descripción')
                ->rows(2)
                ->maxLength(500)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('descripcion')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ingreso' => 'success',
                        'egreso'  => 'danger',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                TextColumn::make('origen')
                    ->label('Origen')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string =>
                        MovimientoCaja::origenes()[$state] ?? $state
                    ),

                TextColumn::make('monto')
                    ->label('Monto')
                    ->money('BOB')
                    ->color(fn (MovimientoCaja $record): string =>
                        $record->tipo === 'ingreso' ? 'success' : 'danger'
                    ),

                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(50)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('tipo')->options(MovimientoCaja::tipos()),
                SelectFilter::make('origen')->options(MovimientoCaja::origenes()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Registrar Movimiento')
                    ->visible(fn (): bool =>
                        $this->ownerRecord->estado === 'abierta'
                    ),
            ])
            ->actions([])
            ->defaultSort('created_at', 'desc');
    }
}