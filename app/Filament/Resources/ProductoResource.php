<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductoResource\Pages;
use App\Filament\Resources\ProductoResource\RelationManagers;
use App\Models\CategoriaProducto;
use App\Models\Producto;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductoResource extends Resource
{
    protected static ?string $model            = Producto::class;
    protected static ?string $navigationIcon   = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel  = 'Productos';
    protected static ?string $modelLabel       = 'Producto';
    protected static ?string $pluralModelLabel = 'Productos';
    protected static ?int    $navigationSort   = 2;
    protected static ?string $navigationGroup  = 'Cafetería';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Información General')
                ->schema([
                    Select::make('categoria_id')
                        ->label('Categoría')
                        ->options(
                            CategoriaProducto::orderBy('nombre')->pluck('nombre', 'id')
                        )
                        ->searchable()
                        ->required()
                        ->preload(),

                    TextInput::make('nombre')
                        ->label('Nombre del Producto')
                        ->required()
                        ->maxLength(200),

                    Textarea::make('descripcion')
                        ->label('Descripción')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Precio y Stock')
                ->schema([
                    TextInput::make('precio')
                        ->label('Precio (Bs.)')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->step(0.01)
                        ->prefix('Bs.'),

                    TextInput::make('stock_actual')
                        ->label('Stock Actual')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->default(0)
                        ->suffix('unidades'),

                    Toggle::make('es_activo')
                        ->label('Producto Activo')
                        ->default(true)
                        ->helperText('Los productos inactivos no aparecen en pedidos')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Imagen')
                ->schema([
                    TextInput::make('url_imagen')
                        ->label('URL de Imagen')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://...')
                        ->columnSpanFull(),
                ])
                ->collapsed(),
        ]);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('url_imagen')
                    ->label('')
                    ->width(50)
                    ->height(50)
                    ->circular()
                    ->defaultImageUrl('https://ui-avatars.com/api/?name=P&background=random'),

                TextColumn::make('nombre')
                    ->label('Producto')
                    ->searchable()
                    ->sortable()
                    ->description(
                        fn (Producto $record): ?string =>
                            $record->descripcion
                                ? \Illuminate\Support\Str::limit($record->descripcion, 50)
                                : null
                    ),

                TextColumn::make('categoria.nombre')
                    ->label('Categoría')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('precio')
                    ->label('Precio')
                    ->money('BOB')
                    ->sortable(),

                TextColumn::make('stock_actual')
                    ->label('Stock')
                    ->sortable()
                    ->badge()
                    ->color(fn (Producto $record): string => match (true) {
                        $record->stock_actual <= 0 => 'danger',
                        $record->stock_actual <= 5 => 'warning',
                        default                    => 'success',
                    })
                    ->formatStateUsing(fn (int $state): string => $state . ' u.'),

                IconColumn::make('es_activo')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                SelectFilter::make('categoria_id')
                    ->label('Categoría')
                    ->options(
                        CategoriaProducto::orderBy('nombre')->pluck('nombre', 'id')
                    )
                    ->searchable(),

                TernaryFilter::make('es_activo')
                    ->label('Estado')
                    ->trueLabel('Solo activos')
                    ->falseLabel('Solo inactivos')
                    ->placeholder('Todos'),

                Filter::make('sin_stock')
                    ->label('Sin Stock')
                    ->query(fn (Builder $query) => $query->where('stock_actual', '<=', 0)),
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
            RelationManagers\MovimientosStockRelationManager::class,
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
            'index'  => Pages\ListProductos::route('/'),
            'create' => Pages\CreateProducto::route('/create'),
            'view'   => Pages\ViewProducto::route('/{record}'),
            'edit'   => Pages\EditProducto::route('/{record}/edit'),
        ];
    }
}