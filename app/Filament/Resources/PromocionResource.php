<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromocionResource\Pages;
use App\Filament\Resources\PromocionResource\RelationManagers;
use App\Models\Promocion;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PromocionResource extends Resource
{
    protected static ?string $model            = Promocion::class;
    protected static ?string $navigationIcon   = 'heroicon-o-tag';
    protected static ?string $navigationLabel  = 'Promociones';
    protected static ?string $modelLabel       = 'Promoción';
    protected static ?string $pluralModelLabel = 'Promociones';
    protected static ?int    $navigationSort   = 3;
    protected static ?string $navigationGroup  = 'Cafetería';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([

            Section::make('Información de la Promoción')
                ->schema([
                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),

                    Textarea::make('descripcion')
                        ->label('Descripción')
                        ->rows(2)
                        ->maxLength(500)
                        ->columnSpanFull(),

                    Select::make('aplica_a')
                        ->label('Aplica a')
                        ->options(Promocion::tiposAplica())
                        ->required()
                        ->native(false)
                        ->live()
                        ->helperText('General = aplica a todos los productos/cabañas sin asignar específicos'),

                    Toggle::make('es_activa')
                        ->label('Promoción Activa')
                        ->default(true)
                        ->helperText('Solo las activas y vigentes se aplican en pedidos'),
                ])
                ->columns(2),

            Section::make('Descuento')
                ->schema([
                    Select::make('tipo_descuento')
                        ->label('Tipo de Descuento')
                        ->options(Promocion::tiposDescuento())
                        ->required()
                        ->native(false)
                        ->live(),

                    TextInput::make('valor_descuento')
                        ->label(fn (Get $get): string =>
                            $get('tipo_descuento') === 'porcentaje'
                                ? 'Porcentaje de descuento (%)'
                                : 'Monto de descuento (Bs.)'
                        )
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->maxValue(fn (Get $get): float =>
                            $get('tipo_descuento') === 'porcentaje' ? 100 : 9999
                        )
                        ->suffix(fn (Get $get): string =>
                            $get('tipo_descuento') === 'porcentaje' ? '%' : 'Bs.'
                        )
                        ->step(0.01),
                ])
                ->columns(2),

            Section::make('Vigencia')
                ->schema([
                    DatePicker::make('fecha_inicio')
                        ->label('Fecha Inicio')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->nullable(),

                    DatePicker::make('fecha_fin')
                        ->label('Fecha Fin')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->nullable()
                        ->afterOrEqual('fecha_inicio')
                        ->helperText('Dejar vacío = sin fecha límite'),
                ])
                ->columns(2),
        ]);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Promoción')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Promocion $record): ?string =>
                        $record->descripcion
                            ? \Illuminate\Support\Str::limit($record->descripcion, 50)
                            : null
                    ),

                TextColumn::make('aplica_a')
                    ->label('Aplica a')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'productos' => 'info',
                        'cabañas'   => 'success',
                        'ambos'     => 'warning',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string =>
                        Promocion::tiposAplica()[$state] ?? $state
                    ),

                TextColumn::make('descuento_display')
                    ->label('Descuento')
                    ->getStateUsing(fn (Promocion $record): string =>
                        $record->tipo_descuento === 'porcentaje'
                            ? "{$record->valor_descuento}%"
                            : "Bs. {$record->valor_descuento}"
                    )
                    ->badge()
                    ->color('danger'),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date('d/m/Y')
                    ->placeholder('Sin límite'),

                TextColumn::make('fecha_fin')
                    ->label('Fin')
                    ->date('d/m/Y')
                    ->placeholder('Sin límite'),

                TextColumn::make('vigencia')
                    ->label('Estado')
                    ->getStateUsing(fn (Promocion $record): string =>
                        $record->estaVigente() ? 'vigente' : 'vencida'
                    )
                    ->badge()
                    ->color(fn (string $state): string =>
                        $state === 'vigente' ? 'success' : 'gray'
                    )
                    ->formatStateUsing(fn (string $state): string =>
                        $state === 'vigente' ? '✅ Vigente' : '❌ Vencida'
                    ),

                IconColumn::make('es_activa')
                    ->label('Activa')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('aplica_a')
                    ->label('Aplica a')
                    ->options(Promocion::tiposAplica()),

                Filter::make('vigentes')
                    ->label('Solo vigentes')
                    ->query(fn (Builder $query) =>
                        $query->where('es_activa', true)
                            ->where(fn ($q) =>
                                $q->whereNull('fecha_fin')
                                  ->orWhere('fecha_fin', '>=', now())
                            )
                    ),

                Filter::make('activas')
                    ->label('Solo activas')
                    ->query(fn (Builder $query) => $query->where('es_activa', true)),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->requiresConfirmation(),
                ]),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    // ─── RELATION MANAGERS ────────────────────────────────────────

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\ProductosRelationManager::class,
            RelationManagers\CabanasRelationManager::class,
        ];
    }

    // ─── PAGES ────────────────────────────────────────────────────

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPromociones::route('/'),
            'create' => Pages\CreatePromocion::route('/create'),
            'view'   => Pages\ViewPromocion::route('/{record}'),
            'edit'   => Pages\EditPromocion::route('/{record}/edit'),
        ];
    }
}