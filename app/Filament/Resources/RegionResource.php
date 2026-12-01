<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegionResource\Pages\ManageRegions;
use App\Models\ProductAttribute;
use App\Support\CountryCatalog;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use UnitEnum;

class RegionResource extends Resource
{
    protected static ?string $model = ProductAttribute::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $navigationLabel = 'Regiones';
    protected static ?string $modelLabel = 'región';
    protected static ?string $pluralModelLabel = 'regiones';
    protected static ?int $navigationSort = 41;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'region');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('type')->default('region')->dehydrated(),
            TextInput::make('value')->label('Nombre de la región')->required()->maxLength(255)
                ->disabledOn('edit')
                ->unique(table: 'product_attributes', column: 'value', ignoreRecord: true, modifyRuleUsing: fn ($rule) => $rule->where('type', 'region'))
                ->helperText('El nombre identifica esta región en los productos existentes.'),
            CheckboxList::make('countries')->label('Países habilitados')->options(collect(CountryCatalog::options())->mapWithKeys(
                fn (string $name, string $code): array => [$code => new HtmlString(
                    '<span class="region-country-label"><img src="https://flagcdn.com/24x18/'.strtolower($code).'.png" width="24" height="18" loading="lazy" referrerpolicy="no-referrer" alt=""> <span>'.e($name).'</span></span>'
                )],
            )->all())->allowHtml()
                ->searchable()->bulkToggleable()->columns(['default' => 1, 'md' => 3])->required()
                ->in(CountryCatalog::codes())
                ->helperText('Selecciona únicamente los países donde el proveedor permite activar el producto.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('value')->label('Región')->searchable()->sortable(),
            TextColumn::make('countries')->label('Países habilitados')
                ->state(fn (ProductAttribute $record) => is_array($record->countries) ? count($record->countries).' países' : 'Sin configurar'),
        ])->defaultSort('value')->recordActions([
            EditAction::make()->label('Configurar países')->modalDescription('Los cambios se aplican a todos los productos que usan esta región.'),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRegions::route('/')];
    }
}
