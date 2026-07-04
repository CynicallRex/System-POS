<?php

namespace App\Filament\Resources\PromocionResource\RelationManagers;

use App\Models\Producto;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\AttachAction;
use Filament\Tables\Actions\DetachAction;
use Filament\Tables\Actions\DetachBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductosRelationManager extends RelationManager
{
    protected static string  $relationship = 'productos';
    protected static ?string $title        = 'Productos con esta Promoción';
    protected static ?string $modelLabel   = 'Producto';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nombre')
            ->columns([
                TextColumn::make('nombre')->label('Producto')->searchable(),
                TextColumn::make('categoria.nombre')->label('Categoría')->badge()->color('gray'),
                TextColumn::make('precio')->label('Precio Original')->money('BOB'),
                TextColumn::make('precio_con_descuento')
                    ->label('Precio con Descuento')
                    ->getStateUsing(fn (Producto $record): string =>
                        'Bs. ' . number_format(
                            $this->ownerRecord->aplicarA(floatval($record->precio)), 2
                        )
                    )
                    ->color('success'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Agregar Producto')
                    ->preloadRecordSelect()
                    ->recordSelectOptionsQuery(fn ($query) =>
                        $query->where('es_activo', true)->orderBy('nombre')
                    ),
            ])
            ->actions([
                DetachAction::make()->label('Quitar'),
            ])
            ->bulkActions([
                DetachBulkAction::make()->label('Quitar seleccionados'),
            ]);
    }
}