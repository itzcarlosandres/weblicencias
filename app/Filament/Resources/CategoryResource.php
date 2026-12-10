<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CategoryResource extends Resource
{
    private const MENU_ICONS = [
        'fa-solid fa-layer-group' => 'Categoría general',
        'fa-brands fa-windows' => 'Windows',
        'fa-brands fa-microsoft' => 'Microsoft / Office',
        'fa-solid fa-file-word' => 'Documentos / Office',
        'fa-solid fa-shield-halved' => 'Antivirus / Seguridad',
        'fa-solid fa-server' => 'Servidores',
        'fa-solid fa-desktop' => 'Software / Computadora',
        'fa-solid fa-gamepad' => 'Videojuegos',
        'fa-brands fa-steam' => 'Steam',
        'fa-brands fa-playstation' => 'PlayStation',
        'fa-brands fa-xbox' => 'Xbox',
        'fa-brands fa-apple' => 'Apple',
        'fa-brands fa-android' => 'Android',
        'fa-brands fa-linux' => 'Linux',
        'fa-brands fa-spotify' => 'Spotify',
        'fa-solid fa-film' => 'Streaming / Películas',
        'fa-solid fa-gift' => 'Tarjetas de regalo',
        'fa-solid fa-key' => 'Licencias / Claves',
        'fa-solid fa-cloud' => 'Servicios en la nube',
        'fa-solid fa-graduation-cap' => 'Educación',
        'fa-solid fa-tag' => 'Ofertas',
    ];

    protected static ?string $model = Category::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $modelLabel = 'categoría';
    protected static ?string $pluralModelLabel = 'categorías';
    protected static ?string $navigationLabel = 'Categorías';
    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(255),
            Select::make('parent_id')->label('Categoría principal')->relationship(
                name: 'parent', titleAttribute: 'name',
                modifyQueryUsing: fn (Builder $query, ?Category $record) => $query->whereNull('parent_id')->where('is_active', true)->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey())),
            )->searchable()->preload(),
            Textarea::make('description')->label('Descripción')->columnSpanFull(),
            Select::make('icon')->label('Icono del menú')
                ->options(function (?Category $record): array {
                    $options = [];
                    foreach (self::MENU_ICONS as $icon => $label) {
                        $options[$icon] = '<span><i class="'.e($icon).'" aria-hidden="true" style="width:1.5rem"></i>'.e($label).'</span>';
                    }
                    if (filled($record?->icon) && ! array_key_exists($record->icon, $options)) {
                        $options[$record->icon] = 'Actual: '.e($record->icon);
                    }
                    return $options;
                })
                ->allowHtml()->searchable()->preload()->native(false)
                ->placeholder('Icono predeterminado')
                ->helperText('Se muestra en el menú de categorías y subcategorías de la tienda.'),
            TextInput::make('order')->label('Orden')->numeric()->integer()->minValue(0)->default(0),
            Toggle::make('is_active')->label('Activa')->default(true),
            TextInput::make('meta_title')->label('Título SEO')->maxLength(255),
            Textarea::make('meta_description')->label('Descripción SEO')->maxLength(500)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
            TextColumn::make('parent.name')->label('Categoría principal')->placeholder('—'),
            TextColumn::make('order')->label('Orden')->sortable(),
            IconColumn::make('is_active')->label('Activa')->boolean(),
            TextColumn::make('created_at')->label('Creada')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->defaultSort('created_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
