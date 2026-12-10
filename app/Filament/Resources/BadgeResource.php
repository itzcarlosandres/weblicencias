<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BadgeResource\Pages\CreateBadge;
use App\Filament\Resources\BadgeResource\Pages\EditBadge;
use App\Filament\Resources\BadgeResource\Pages\ListBadges;
use App\Models\Badge;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class BadgeResource extends Resource
{
    public const PRESET_ICONS = [
        'fa-solid fa-star' => 'Estrella (Destacado)',
        'fa-solid fa-fire' => 'Fuego (Más vendido / Hot)',
        'fa-solid fa-bolt' => 'Rayo (Entrega instantánea / Flash)',
        'fa-solid fa-crown' => 'Corona (Premium / VIP)',
        'fa-solid fa-gem' => 'Diamante (Exclusivo)',
        'fa-solid fa-shield-halved' => 'Escudo (Garantía / Seguro)',
        'fa-solid fa-tag' => 'Etiqueta (Oferta)',
        'fa-solid fa-percent' => 'Porcentaje (Descuento)',
        'fa-solid fa-award' => 'Medalla (Recomendado)',
        'fa-solid fa-rocket' => 'Cohete (Nuevo lanzamiento)',
        'fa-solid fa-thumbs-up' => 'Pulgar arriba (Popular)',
        'fa-solid fa-clock' => 'Reloj (Tiempo limitado)',
        'fa-solid fa-gift' => 'Regalo (Promoción)',
        'fa-solid fa-heart' => 'Corazón (Favorito)',
        'fa-solid fa-check-double' => 'Doble check (Verificado)',
        'fa-solid fa-key' => 'Llave (Licencia original)',
        'fa-solid fa-trophy' => 'Trofeo (Top ventas)',
    ];

    protected static ?string $model = Badge::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $modelLabel = 'insignia';
    protected static ?string $pluralModelLabel = 'insignias';
    protected static ?string $navigationLabel = 'Insignias';
    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detalles de la insignia')
                ->description('Define el nombre, color y elige un icono o sube una imagen personalizada.')
                ->schema([
                    TextInput::make('name')->label('Nombre')->required()->maxLength(20),
                    Select::make('color')->label('Color')->required()->options([
                        'orange' => 'Coral / Naranja',
                        'red' => 'Rojo',
                        'green' => 'Verde',
                        'yellow' => 'Amarillo',
                        'blue' => 'Azul',
                        'purple' => 'Morado',
                    ])->default('orange'),
                    Select::make('icon')
                        ->label('Icono predefinido')
                        ->options(self::PRESET_ICONS)
                        ->searchable()
                        ->placeholder('Selecciona un icono')
                        ->helperText('Elige un icono de la lista o sube una imagen abajo.'),
                    Toggle::make('is_active')->label('Activa')->default(true),
                    FileUpload::make('image')
                        ->label('O subir imagen de insignia')
                        ->disk('public')
                        ->directory('badges')
                        ->image()
                        ->maxSize(1024)
                        ->helperText('Opcional: si subes una imagen, se mostrará en lugar del icono.')
                        ->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('image')->label('Imagen')->disk('public')->circular()->defaultImageUrl(null)->placeholder('—'),
            TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
            TextColumn::make('color')->label('Color')->badge(),
            TextColumn::make('icon')->label('Icono')->formatStateUsing(fn (?string $state) => self::PRESET_ICONS[$state] ?? ($state ?: '—')),
            IconColumn::make('is_active')->label('Activa')->boolean(),
        ])->defaultSort('created_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBadges::route('/'), 'create' => CreateBadge::route('/create'), 'edit' => EditBadge::route('/{record}/edit')];
    }
}
