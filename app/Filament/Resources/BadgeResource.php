<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BadgeResource\Pages\CreateBadge;
use App\Filament\Resources\BadgeResource\Pages\EditBadge;
use App\Filament\Resources\BadgeResource\Pages\ListBadges;
use App\Models\Badge;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BadgeResource extends Resource
{
    protected static ?string $model = Badge::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $modelLabel = 'insignia';
    protected static ?string $pluralModelLabel = 'insignias';
    protected static ?string $navigationLabel = 'Insignias';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(20),
            Select::make('color')->label('Color')->required()->options(['blue' => 'Azul', 'red' => 'Rojo', 'green' => 'Verde', 'yellow' => 'Amarillo', 'purple' => 'Morado', 'orange' => 'Naranja'])->default('blue'),
            TextInput::make('icon')->label('Icono')->maxLength(50)->helperText('Clase de icono, por ejemplo fa-solid fa-star.'),
            Toggle::make('is_active')->label('Activa')->default(false),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
            TextColumn::make('color')->label('Color'),
            TextColumn::make('icon')->label('Icono')->placeholder('—'),
            IconColumn::make('is_active')->label('Activa')->boolean(),
        ])->defaultSort('created_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBadges::route('/'), 'create' => CreateBadge::route('/create'), 'edit' => EditBadge::route('/{record}/edit')];
    }
}
