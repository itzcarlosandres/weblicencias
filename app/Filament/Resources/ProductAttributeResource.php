<?php
namespace App\Filament\Resources;

use App\Filament\Resources\ProductAttributeResource\Pages\ManageProductAttributes;
use App\Models\ProductAttribute;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ProductAttributeResource extends Resource
{
    protected static ?string $model = ProductAttribute::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $modelLabel = 'atributo';
    protected static ?string $pluralModelLabel = 'atributos';
    protected static ?string $navigationLabel = 'Atributos';
    protected static ?int $navigationSort = 40;

    private const TYPES = ['region' => 'Región', 'activation_method' => 'Método de activación', 'platform' => 'Plataforma', 'product_type' => 'Tipo de producto'];
    private const PLATFORM_ICONS = [
        'fa-brands fa-windows' => 'Windows', 'fa-brands fa-apple' => 'Apple / macOS / iOS',
        'fa-brands fa-android' => 'Android', 'fa-brands fa-linux' => 'Linux',
        'fa-brands fa-steam' => 'Steam', 'fa-brands fa-playstation' => 'PlayStation',
        'fa-brands fa-xbox' => 'Xbox', 'fa-solid fa-desktop' => 'PC / Multiplataforma',
    ];

    private static function platformIcon(ProductAttribute $record): ?string
    {
        if (filled($record->icon)) return $record->icon;
        if ($record->type !== 'platform') return null;
        $value = mb_strtolower($record->value);
        return match (true) {
            str_contains($value, 'windows') => 'fa-brands fa-windows',
            str_contains($value, 'apple'), str_contains($value, 'mac'), str_contains($value, 'ios') => 'fa-brands fa-apple',
            str_contains($value, 'android') => 'fa-brands fa-android',
            str_contains($value, 'linux') => 'fa-brands fa-linux',
            str_contains($value, 'steam') => 'fa-brands fa-steam',
            str_contains($value, 'playstation'), str_contains($value, 'ps4'), str_contains($value, 'ps5') => 'fa-brands fa-playstation',
            str_contains($value, 'xbox') => 'fa-brands fa-xbox',
            str_contains($value, 'pc'), str_contains($value, 'multi') => 'fa-solid fa-desktop',
            default => null,
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label('Tipo')->options(self::TYPES)->required()->disabledOn('edit'),
            TextInput::make('value')->label('Valor')->required()->maxLength(255),
            TextInput::make('icon')->label('Icono')->maxLength(255)
                ->helperText('Elige un icono de plataforma o escribe una clase de Font Awesome.')
                ->suffixAction(Action::make('chooseIcon')->label('Elegir icono')->icon('heroicon-o-squares-2x2')
                    ->schema([Select::make('icon')->label('Plataforma')->options(self::PLATFORM_ICONS)->required()])
                    ->action(fn (array $data, Set $set) => $set('icon', $data['icon']))),
            FileUpload::make('image')->label('Imagen')->disk('public')->directory('attributes')->image()->maxSize(2048),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('type')->label('Tipo')->formatStateUsing(fn (string $state) => self::TYPES[$state] ?? $state)->sortable(),
            TextColumn::make('value')->label('Valor')->searchable()->sortable(),
            TextColumn::make('icon')->label('Icono')->state(fn (ProductAttribute $record) => self::platformIcon($record))
                ->formatStateUsing(function (?string $state): string {
                    if (! $state || ! preg_match('/\A(?:fa-(?:brands|solid|regular|light|duotone) )?fa-[a-z0-9-]+\z/', $state)) return '—';
                    return '<span class="'.e($state).'" aria-hidden="true"></span> <span class="sr-only">'.e(self::PLATFORM_ICONS[$state] ?? 'Icono').'</span>';
                })->html(),
        ])->filters([SelectFilter::make('type')->label('Tipo')->options(self::TYPES)])
            ->defaultSort('value')->recordActions([
                EditAction::make()->modalDescription('Los cambios en el valor no modifican automáticamente los productos existentes.'),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array { return ['index' => ManageProductAttributes::route('/')]; }
}
