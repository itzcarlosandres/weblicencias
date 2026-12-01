<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Filament\Resources\OrderResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentOrders extends TableWidget
{
    protected static ?string $heading = 'Pedidos recientes';
    protected static ?bool $isLazyLoaded = false;

    public function table(Table $table): Table
    {
        return $table->query(fn (): Builder => Order::query()->with('user')->latest())
            ->columns([
                TextColumn::make('order_number')->label('Pedido'),
                TextColumn::make('user.name')->label('Cliente')->placeholder('—'),
                TextColumn::make('status_label')->label('Estado')->badge(),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => currency_format($state)),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y'),
            ])->paginated([10])->defaultPaginationPageOption(10)
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]));
    }
}
