<?php
namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewTicket extends ViewRecord
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')->label('Responder')->schema([Textarea::make('message')->label('Mensaje')->required()])
                ->action(function (array $data): void {
                    $this->record->messages()->create(['user_id' => auth()->id(), 'message' => $data['message']]);
                    if ($this->record->status !== 'closed') $this->record->update(['status' => 'answered']);
                    $this->record->unsetRelation('messages');
                }),
            Action::make('changeStatus')->label('Cambiar estado')->schema([
                Select::make('status')->label('Estado')->options(['open' => 'Abierto', 'answered' => 'Respondido', 'closed' => 'Cerrado'])->required()->default(fn () => $this->record->status),
            ])->action(fn (array $data) => $this->record->update(['status' => $data['status']])),
            DeleteAction::make()->using(fn (Ticket $record) => DB::transaction(function () use ($record) { $record->messages()->delete(); return $record->delete(); })),
        ];
    }
}
