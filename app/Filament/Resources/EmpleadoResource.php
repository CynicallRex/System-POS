<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmpleadoResource\Pages;
use App\Models\Empleado;
use Filament\Forms\Components\Section;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EmpleadoResource extends Resource
{
    protected static ?string $model            = Empleado::class;
    protected static ?string $navigationIcon   = 'heroicon-o-identification';
    protected static ?string $navigationLabel  = 'Empleados';
    protected static ?string $modelLabel       = 'Empleado';
    protected static ?string $pluralModelLabel = 'Empleados';
    protected static ?int    $navigationSort   = 2;
    protected static ?string $navigationGroup  = 'Usuarios';

    // ─── FORM ─────────────────────────────────────────────────────

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Datos del Empleado')
                ->schema([
                    TextInput::make('nombre_completo')
                        ->label('Nombre Completo')
                        ->required()
                        ->maxLength(200)
                        ->columnSpanFull(),

                    TextInput::make('email')
                        ->label('Correo Electrónico')
                        ->email()
                        ->unique(ignoreRecord: true)
                        ->maxLength(150)
                        ->columnSpan(1),

                    Toggle::make('activo')
                        ->label('Empleado Activo')
                        ->default(true)
                        ->helperText('Solo los empleados activos aparecen en las reservas')
                        ->columnSpan(1),
                ])
                ->columns(2),
        ]);
    }

    // ─── TABLE ────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->width(60),

                TextColumn::make('nombre_completo')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->copyable()
                    ->copyMessage('Email copiado'),

                TextColumn::make('reservas_count')
                    ->label('Reservas atendidas')
                    ->counts('reservas')
                    ->badge()
                    ->color('info'),

                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),

                TernaryFilter::make('activo')
                    ->label('Estado')
                    ->trueLabel('Solo activos')
                    ->falseLabel('Solo inactivos')
                    ->placeholder('Todos'),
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
            ->defaultSort('nombre_completo')
            ->striped();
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
            'index'  => Pages\ListEmpleados::route('/'),
            'create' => Pages\CreateEmpleado::route('/create'),
            'view'   => Pages\ViewEmpleado::route('/{record}'),
            'edit'   => Pages\EditEmpleado::route('/{record}/edit'),
        ];
    }
}