<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Filament\Resources\ProductResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopProducts extends TableWidget
{
    protected static ?string $heading = 'Productos más vendidos';
    protected static ?bool $isLazyLoaded = false;

    public function table(Table $table): Table
    {
        return $table->query(fn (): Builder => Product::query()->with('category')->orderByDesc('sold_count'))
            ->columns([
                TextColumn::make('name')->label('Producto')->limit(35),
                TextColumn::make('category.name')->label('Categoría')->placeholder('—'),
                TextColumn::make('sold_count')->label('Vendidos'),
            ])->paginated([5])->defaultPaginationPageOption(5)
            ->recordUrl(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record]));
    }
}
