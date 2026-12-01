<?php
namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Filament\Support\DigitalInventoryImport;
use App\Http\Controllers\Admin\AdminProductController;
use App\Mail\WishlistPriceDropMail;
use App\Models\Wishlist;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $oldPrice = $record->discounted_price;
        $oldImage = $record->image;
        $record->update($data);
        if ($oldImage && $oldImage !== $record->image) Storage::disk('public')->delete($oldImage);
        $newPrice = $record->discounted_price;
        if ($newPrice < $oldPrice) {
            foreach (Wishlist::where('product_id', $record->id)->with('user')->get()->pluck('user')->filter() as $user) {
                Mail::to($user->email)->queue(new WishlistPriceDropMail($record, $oldPrice, $newPrice));
            }
        }
        return $record;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importLicenses')->label('Importar licencias')->icon('heroicon-o-key')
                ->modalDescription('Selecciona el tipo de entrega. Los duplicados se omiten y el stock se actualiza.')
                ->schema(DigitalInventoryImport::fields())
                ->action(function (array $data): void {
                    $result = DigitalInventoryImport::import($this->record, $data, notifyWaitlist: true);
                    $this->record->refresh();
                    $this->fillForm();
                    Notification::make()->title("Importadas: {$result['imported']} · Omitidas: {$result['skipped']}")->success()->send();
                }),
            DeleteAction::make(),
        ];
    }
}
