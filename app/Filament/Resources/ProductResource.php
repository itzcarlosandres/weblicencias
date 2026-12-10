<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Http\Controllers\Admin\AiController;
use App\Models\Product;
use App\Models\ProductAttribute;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';
    protected static ?string $modelLabel = 'producto';
    protected static ?string $pluralModelLabel = 'productos';
    protected static ?string $navigationLabel = 'Productos';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
            Group::make([
            Section::make('Información del producto')->description('Presenta el producto y explica qué incluye.')->schema([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255)->columnSpanFull()->suffixAction(
                    Action::make('generateAi')->label('Generar contenido con IA')->icon('heroicon-o-sparkles')->requiresConfirmation()
                        ->modalDescription('Se enviará el nombre del producto al servicio de IA configurado y se reemplazarán los campos de descripción y SEO.')
                        ->action(function (Get $get, Set $set): void {
                            $name = $get('name');
                            if (! is_string($name) || trim($name) === '') {
                                Notification::make()->title('Escribe primero el nombre del producto')->warning()->send();
                                return;
                            }
                            $response = app(AiController::class)->generateProductSeo(Request::create('/', 'POST', ['product_name' => $name]));
                            $result = $response->getData(true);
                            if (! ($result['success'] ?? false)) {
                                Notification::make()->title('No se pudo generar el contenido')->body($result['message'] ?? 'Inténtalo de nuevo.')->danger()->send();
                                return;
                            }
                            foreach (['description', 'meta_title', 'meta_description'] as $field) {
                                if (isset($result['data'][$field])) $set($field, $result['data'][$field]);
                            }
                            Notification::make()->title('Contenido generado. Revísalo antes de guardar.')->success()->send();
                        })
                ),
                RichEditor::make('description')
                    ->label('Descripción')
                    ->minHeight('150px')
                    ->maxHeight('260px')
                    ->columnSpanFull(),
                RichEditor::make('important_note')
                    ->label('Nota importante')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->minHeight('90px')
                    ->maxHeight('160px')
                    ->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
            Section::make('Precio e inventario')->description('Define el precio de venta y las existencias disponibles.')->schema([
                TextInput::make('price')->label('Precio')->numeric()->minValue(0)->required(),
                TextInput::make('compare_price')->label('Precio anterior')->numeric()->minValue(0),
                TextInput::make('discount')->label('Descuento (%)')->numeric()->minValue(0)->maxValue(100)->required()->default(0),
                TextInput::make('stock')->label('Stock')->integer()->minValue(0)->required()->default(0)
                    ->helperText('Al importar o asignar licencias, el stock se actualiza según las claves disponibles.'),
            ])->columns(2),
            Section::make('Detalles de la licencia')->description('Información de activación, entrega y garantía.')->schema([
                ...array_map(fn (string $type, string $label) => Select::make($type)->label($label)
                    ->options(function (?Product $record) use ($type): array {
                        $options = ProductAttribute::where('type', $type)->orderBy('value')->pluck('value', 'value')->all();
                        $current = $record?->{$type};
                        if (filled($current)) $options[$current] = $current;
                        return $options;
                    })->searchable()->helperText($type === 'region' ? 'Configura las regiones y sus países en Catálogo → Regiones.' : 'Las opciones se administran en Catálogo → Atributos.'), ['platform', 'region', 'activation_method'], ['Plataforma', 'Región', 'Método de activación']),
                TextInput::make('delivery_time')->label('Tiempo de entrega')->maxLength(255)->required()->default('Instantánea'),
                TextInput::make('warranty_days')->label('Garantía (días)')->integer()->minValue(0)->required()->default(30),
            ])->columns(2),
            Section::make('Posicionamiento SEO')->description('Personaliza cómo se presenta el producto en buscadores.')->schema([
                TextInput::make('meta_title')->label('Título SEO')->maxLength(255),
                Textarea::make('meta_description')->label('Descripción SEO')->maxLength(500),
            ]),
            ])->columnSpan(['default' => 1, 'lg' => 2]),
            Group::make([
            Section::make('Publicación')->description('Controla la disponibilidad en la tienda.')->schema([
                Toggle::make('is_active')->label('Activo')->default(true),
            ]),
            Section::make('Imagen del producto')->description('Agrega la imagen que verán tus clientes.')->schema([
                FileUpload::make('image')->label('Imagen')->disk('public')->directory('products')->image()->maxSize(2048)->helperText('Tamaño máximo: 2 MB.'),
            ]),
            Section::make('Organización')->description('Clasifica el producto en tu catálogo.')->schema([
                Select::make('category_id')->label('Categoría')->relationship('category', 'name')->searchable()->preload()->required(),
                Select::make('brand_id')->label('Marca')->relationship('brand', 'name')->searchable()->preload(),
                Select::make('type')->label('Tipo')->options(function (?Product $record): array {
                    $defaults = ['license' => 'Licencia', 'software' => 'Software', 'giftcard' => 'Tarjeta de regalo', 'subscription' => 'Suscripción'];
                    $custom = ProductAttribute::where('type', 'product_type')->orderBy('value')->pluck('value', 'value')->all();
                    $options = $defaults + $custom;
                    $current = $record?->type;
                    if (filled($current) && ! isset($options[$current])) {
                        $options[$current] = $current;
                    }
                    return $options;
                })->searchable()->required()->default('license')->helperText('Agrega más tipos en Catálogo → Atributos (Tipo de producto).'),
                Select::make('badge_id')->label('Insignia')->relationship('badge', 'name')->searchable()->preload(),
            ]),
            Section::make('Visibilidad y promociones')->description('Elige dónde destacar este producto.')->schema([
                Toggle::make('is_featured')->label('Destacado'), Toggle::make('is_bundle')->label('Paquete'),
                Toggle::make('is_bestseller')->label('Más vendido'), Toggle::make('is_top_deal')->label('Oferta destacada'),
                Toggle::make('is_flash_sale')->label('Oferta relámpago'), DateTimePicker::make('flash_sale_end')->label('Fin de la oferta'),
            ]),
            ])->columnSpan(['default' => 1, 'lg' => 1]),
            ])->columnSpanFull(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Producto')->searchable()->sortable(),
            TextColumn::make('sku')->label('SKU')->searchable(),
            TextColumn::make('category.name')->label('Categoría')->placeholder('—'),
            TextColumn::make('price')->label('Precio')->numeric(decimalPlaces: 2)->sortable(),
            TextColumn::make('stock')->label('Stock')->sortable(),
            ViewColumn::make('promotion_flags')->label('Promociones')->view('filament.tables.columns.product-promotion-flags')->disabledClick(),
            IconColumn::make('is_active')->label('Activo')->boolean(),
        ])->filters([SelectFilter::make('category')->label('Categoría')->relationship('category', 'name')])
          ->recordActions([EditAction::make()])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListProducts::route('/'), 'create' => CreateProduct::route('/create'), 'edit' => EditProduct::route('/{record}/edit')];
    }
}
