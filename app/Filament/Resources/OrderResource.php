<?php
namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static string|UnitEnum|null $navigationGroup = 'Ventas';
    protected static ?string $modelLabel = 'pedido';
    protected static ?string $pluralModelLabel = 'pedidos';
    protected static ?string $navigationLabel = 'Pedidos';
    public const STATUSES = ['pending' => 'Pendiente', 'processing' => 'Procesando', 'paid' => 'Pagado', 'delivered' => 'Entregado', 'cancelled' => 'Cancelado', 'refunded' => 'Reembolsado'];

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('order_number')->label('Pedido')->searchable(),
            TextColumn::make('user.name')->label('Cliente')->searchable(),
            TextColumn::make('user.email')->label('Correo')->searchable(),
            TextColumn::make('status_label')->label('Estado')->badge(),
            TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => currency_format($state)),
            TextColumn::make('created_at')->label('Fecha')->dateTime()->sortable(),
        ])->filters([SelectFilter::make('status')->label('Estado')->options(self::STATUSES)])
            ->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Información del pedido')->schema([
                TextEntry::make('order_number')->label('Número'), TextEntry::make('user.name')->label('Cliente'),
                TextEntry::make('user.email')->label('Correo'), TextEntry::make('status_label')->label('Estado'),
                TextEntry::make('payment_method')->label('Método de pago')->placeholder('—'), TextEntry::make('payment_status')->label('Estado de pago')->placeholder('—'),
                TextEntry::make('subtotal')->label('Subtotal')->formatStateUsing(fn ($state) => currency_format($state)),
                TextEntry::make('discount')->label('Descuento')->formatStateUsing(fn ($state) => currency_format($state)),
                TextEntry::make('tax')->label('Impuestos')->formatStateUsing(fn ($state) => currency_format($state)),
                TextEntry::make('total')->label('Total')->formatStateUsing(fn ($state) => currency_format($state)),
                TextEntry::make('coupon.code')->label('Cupón')->placeholder('—'), TextEntry::make('notes')->label('Notas')->placeholder('—'),
            ])->columns(2),
            Section::make('Productos')->schema([
                RepeatableEntry::make('items')->label('')->schema([
                    TextEntry::make('product_name')->label('Producto'), TextEntry::make('quantity')->label('Cantidad'),
                    TextEntry::make('fulfillment_review')->label('Entrega histórica')->state(fn ($record) => $record->license_id && $record->quantity > 1 && ! $record->deliveredLicenses()->exists() ? 'Requiere revisión: solo hay una licencia vinculada a varias unidades.' : 'Sin incidencia histórica detectada'),
                    TextEntry::make('price')->label('Precio')->formatStateUsing(fn ($state) => currency_format($state)),
                    TextEntry::make('total')->label('Subtotal')->state(fn ($record) => currency_format($record->total)),
                ])->columns(2),
            ]),
        ]);
    }

    public static function getPages(): array { return ['index' => ListOrders::route('/'), 'view' => ViewOrder::route('/{record}')]; }
}
