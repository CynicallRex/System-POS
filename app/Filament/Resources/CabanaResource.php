<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CabanaResource\Pages;
use App\Filament\Resources\CabanaResource\RelationManagers;
use App\Models\Cabana;
use App\Models\CabanaImagen;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CabanaResource extends Resource
{
    protected static ?string $model            = Cabana::class;
    protected static ?string $navigationIcon   = 'heroicon-o-home';
    protected static ?string $navigationLabel  = 'Cabañas';
    protected static ?string $modelLabel       = 'Cabaña';
    protected static ?string $pluralModelLabel = 'Cabañas';
    protected static ?int    $navigationSort   = 1;
    protected static ?string $navigationGroup  = 'Cabañas';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Información General')
                ->schema([
                    TextInput::make('nombre')
                        ->label('Nombre de la Cabaña')
                        ->required()
                        ->maxLength(100)
                        ->columnSpanFull(),

                    Textarea::make('descripcion')
                        ->label('Descripción')
                        ->rows(4)
                        ->maxLength(2000)
                        ->columnSpanFull(),

                    Textarea::make('amenities')
                        ->label('Amenities / Servicios')
                        ->rows(3)
                        ->placeholder('Ej: WiFi, TV cable, cocina equipada, parrilla...')
                        ->helperText('Describe los servicios incluidos en la cabaña')
                        ->columnSpanFull(),
                ]),

            Section::make('Capacidad y Precio')
                ->schema([
                    TextInput::make('capacidad')
                        ->label('Capacidad')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->suffix('personas'),

                    TextInput::make('num_cuartos')
                        ->label('Cuartos')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->default(1)
                        ->suffix('cuartos'),

                    TextInput::make('num_banos')
                        ->label('Baños')
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->default(1)
                        ->suffix('baños'),

                    TextInput::make('precio_noche')
                        ->label('Precio por Noche')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->step(0.01)
                        ->prefix('Bs.'),
                ])
                ->columns(2),

            Section::make('Estado')
                ->schema([
                    Select::make('estado_actual')
                        ->label('Estado Actual')
                        ->options(Cabana::estados())
                        ->default(Cabana::ESTADO_DISPONIBLE)
                        ->required()
                        ->native(false),

                    TextInput::make('url_imagen')
                        ->label('Imagen de Portada Principal (URL)')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://...')
                        ->helperText('Esta es la imagen que aparece en el listado'),
                ])
                ->columns(2),

            // ─── GALERÍA DE FOTOS ─────────────────────────────────
            Section::make('📷 Galería de Fotos')
                ->description('Agrega todas las fotos de la cabaña: exterior, interior, habitaciones, baños...')
                ->schema([
                    Repeater::make('imagenes_data')
                        ->label('')
                        ->schema([
                            TextInput::make('url_imagen')
                                ->label('URL de la Foto')
                                ->url()
                                ->required()
                                ->maxLength(500)
                                ->placeholder('https://...')
                                ->columnSpan(2),

                            TextInput::make('titulo')
                                ->label('Título / Ángulo')
                                ->maxLength(100)
                                ->placeholder('Ej: Vista exterior, Sala, Habitación...')
                                ->columnSpan(1),

                            TextInput::make('orden')
                                ->label('Orden')
                                ->numeric()
                                ->default(0)
                                ->minValue(0)
                                ->columnSpan(1),

                            Toggle::make('es_portada')
                                ->label('Usar como portada')
                                ->default(false)
                                ->columnSpan(2),
                        ])
                        ->columns(2)
                        ->addActionLabel('+ Agregar foto')
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string =>
                            $state['titulo'] ?? $state['url_imagen'] ?? 'Nueva foto'
                        )
                        ->defaultItems(0),
                ])
                ->collapsible(),
        ]);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('url_imagen')
                    ->label('')
                    ->width(70)
                    ->height(50)
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=C&background=4f7942&color=fff')
                    ->extraImgAttributes(['style' => 'border-radius:6px;object-fit:cover']),

                TextColumn::make('nombre')
                    ->label('Cabaña')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Cabana $record): ?string =>
                        $record->descripcion
                            ? \Illuminate\Support\Str::limit($record->descripcion, 55)
                            : null
                    ),

                TextColumn::make('capacidad')
                    ->label('Capacidad')
                    ->suffix(' pers.')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('num_cuartos')
                    ->label('Cuartos')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('num_banos')
                    ->label('Baños')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('precio_noche')
                    ->label('Precio/Noche')
                    ->money('BOB')
                    ->sortable(),

                TextColumn::make('imagenes_count')
                    ->label('Fotos')
                    ->counts('imagenes')
                    ->badge()
                    ->color('info'),

                TextColumn::make('estado_actual')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'disponible'        => 'success',
                        'mantenimiento'     => 'warning',
                        'fuera_de_servicio' => 'danger',
                        default             => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => Cabana::estados()[$state] ?? $state)
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('estado_actual')
                    ->label('Estado')
                    ->options(Cabana::estados()),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->requiresConfirmation(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('nombre')
            ->striped();
    }

    // ─── RELATION MANAGERS ────────────────────────────────────────

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\ImagenesRelationManager::class,
        ];
    }

    // ─── SOFT DELETES ─────────────────────────────────────────────

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    // ─── PAGES ────────────────────────────────────────────────────

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListCabanas::route('/'),
            'create' => Pages\CreateCabana::route('/create'),
            'view'   => Pages\ViewCabana::route('/{record}'),
            'edit'   => Pages\EditCabana::route('/{record}/edit'),
        ];
    }
}