<?php
namespace App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()]; }

    public function setPromotionFlag(int $productId, string $flag, bool $enabled): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);
        abort_unless(in_array($flag, ['is_featured', 'is_bundle', 'is_bestseller', 'is_top_deal'], true), 422);

        $product = Product::findOrFail($productId);
        abort_unless(ProductResource::canEdit($product), 403);
        $product->update([$flag => $enabled]);

        $this->flushCachedTableRecords();
        Notification::make()->title('Promoción actualizada')->success()->send();
    }
}
