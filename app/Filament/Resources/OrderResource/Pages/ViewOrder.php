<?php
namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Http\Request;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changeStatus')->label('Cambiar estado')->requiresConfirmation()
                ->schema([Select::make('status')->label('Estado')->options(OrderResource::STATUSES)->required()->default(fn () => $this->record->status)])
                ->action(function (array $data): void { app(AdminOrderController::class)->updateStatus(Request::create('/', 'POST', $data), $this->record); $this->record->refresh(); }),
            Action::make('removeItem')->label('Quitar producto')->color('danger')->requiresConfirmation()
                ->visible(fn () => $this->record->items()->exists())
                ->schema([Select::make('item')->label('Producto')->options(fn () => $this->record->items()->pluck('product_name', 'id')->all())->required()])
                ->action(function (array $data): void { app(AdminOrderController::class)->removeItem(Request::create('/', 'POST'), $this->record, $data['item']); $this->record->refresh(); }),
            Action::make('reminder')->label('Enviar recordatorio')->requiresConfirmation()
                ->visible(fn () => $this->record->status === 'pending')
                ->action(function (): void { app(AdminOrderController::class)->sendReminder($this->record); }),
            DeleteAction::make()->using(function (Order $record): bool { app(AdminOrderController::class)->destroy($record); return true; }),
        ];
    }
}
