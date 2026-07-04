<?php

namespace App\Filament\Resources\ProductoResource\RelationManagers;

use App\Models\MovimientoStock;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MovimientosStockRelationManager extends RelationManager
{
    protected static string  $relationship = 'movimientosStock';
    protected static ?string $title        = 'Movimientos de Stock';
    protected static ?string $modelLabel   = 'Movimiento';

    // ─── FORM ─────────────────────────────────────────────────────

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('tipo')
                ->label('Tipo de Movimiento')
                ->options(MovimientoStock::tipos())
                ->required()
                ->native(false),

            TextInput::make('cantidad')
                ->label('Cantidad')
                ->numeric()
                ->required()
                ->minValue(1)
                ->suffix('unidades'),

            TextInput::make('motivo')
                ->label('Motivo / Observación')
                ->maxLength(255)
                ->placeholder('Ej: Compra a proveedor, ajuste inventario...')
                ->columnSpanFull(),
        ])->columns(2);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('motivo')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'entrada' => 'success',
                        'salida'  => 'danger',
                        'ajuste'  => 'warning',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                TextColumn::make('cantidad')
                    ->label('Cantidad')
                    ->suffix(' u.')
                    ->alignCenter(),

                TextColumn::make('motivo')
                    ->label('Motivo')
                    ->limit(60)
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->options(MovimientoStock::tipos()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Registrar Ajuste')
                    ->after(function ($record) {
                        $producto = $record->producto;
                        match ($record->tipo) {
                            'entrada' => $producto->increment('stock_actual', $record->cantidad),
                            'salida'  => $producto->decrement('stock_actual', $record->cantidad),
                            default   => null,
                        };
                    }),
            ])
            ->actions([
                // Sin acciones: los movimientos son solo auditoría
            ])
            ->defaultSort('created_at', 'desc');
    }
}