<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BrandResource\Pages\CreateBrand;
use App\Filament\Resources\BrandResource\Pages\EditBrand;
use App\Filament\Resources\BrandResource\Pages\ListBrands;
use App\Models\Brand;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BrandResource extends Resource
{
    protected static ?string $model = Brand::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $modelLabel = 'marca';
    protected static ?string $pluralModelLabel = 'marcas';
    protected static ?string $navigationLabel = 'Marcas';
    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(255),
            TextInput::make('icon')->label('Icono')->maxLength(255),
            FileUpload::make('logo')->label('Logo')->disk('public')->directory('brands')->image()->maxSize(2048),
            Toggle::make('is_active')->label('Activa')->default(true),
            Toggle::make('show_on_home')->label('Mostrar en portada')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('logo')->label('Logo')->disk('public'),
            TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
            TextColumn::make('icon')->label('Icono')->placeholder('—'),
            IconColumn::make('is_active')->label('Activa')->boolean(),
            IconColumn::make('show_on_home')->label('En portada')->boolean(),
        ])->defaultSort('created_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBrands::route('/'), 'create' => CreateBrand::route('/create'), 'edit' => EditBrand::route('/{record}/edit')];
    }
}
