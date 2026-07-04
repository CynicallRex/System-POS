<?php

namespace App\Filament\Resources\CabanaResource\RelationManagers;

use App\Models\CabanaImagen;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImagenesRelationManager extends RelationManager
{
    protected static string  $relationship = 'imagenes';
    protected static ?string $title        = 'Galería de Imágenes';
    protected static ?string $modelLabel   = 'Imagen';

    // ─── FORM ─────────────────────────────────────────────────────

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('url_imagen')
                ->label('URL de la Imagen')
                ->url()
                ->required()
                ->maxLength(500)
                ->placeholder('https://...')
                ->columnSpanFull(),

            TextInput::make('titulo')
                ->label('Título / Descripción')
                ->maxLength(100)
                ->placeholder('Ej: Vista exterior, Habitación principal, Baño...')
                ->columnSpan(1),

            TextInput::make('orden')
                ->label('Orden de aparición')
                ->numeric()
                ->default(0)
                ->minValue(0)
                ->columnSpan(1),

            Toggle::make('es_portada')
                ->label('Usar como portada principal')
                ->helperText('Solo una imagen puede ser portada')
                ->default(false)
                ->columnSpanFull()
                ->afterStateUpdated(function ($state, $set, $get, $livewire) {
                    // Si se marca como portada, desmarcar las demás
                    if ($state) {
                        CabanaImagen::where('cabana_id', $livewire->ownerRecord->id)
                            ->update(['es_portada' => false]);
                    }
                })
                ->reactive(),
        ])->columns(2);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titulo')
            ->columns([
                ImageColumn::make('url_imagen')
                    ->label('Vista Previa')
                    ->width(120)
                    ->height(80)
                    ->extraImgAttributes(['style' => 'border-radius:6px;object-fit:cover']),

                TextColumn::make('titulo')
                    ->label('Título')
                    ->placeholder('Sin título')
                    ->searchable(),

                TextColumn::make('orden')
                    ->label('Orden')
                    ->alignCenter()
                    ->sortable(),

                IconColumn::make('es_portada')
                    ->label('Portada')
                    ->boolean()
                    ->trueIcon('heroicon-o-star')
                    ->falseIcon('heroicon-o-star')
                    ->trueColor('warning')
                    ->falseColor('gray'),

                TextColumn::make('created_at')
                    ->label('Agregada')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar Foto')
                    ->icon('heroicon-o-photo'),
            ])
            ->actions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()->requiresConfirmation(),
                ]),
            ])
            ->bulkActions([
                DeleteBulkAction::make(),
            ])
            ->defaultSort('orden');
    }
}