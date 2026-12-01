<?php
namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Http\Controllers\Admin\AdminUserController;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adjustPoints')->label('Ajustar puntos')->requiresConfirmation()->schema([
                TextInput::make('amount')->label('Cantidad')->integer()->minValue(-100000)->maxValue(100000)->required()->notIn([0]),
                TextInput::make('description')->label('Motivo')->required()->maxLength(255),
            ])->action(function (array $data): void {
                $this->record->refresh();
                if ((int) $data['amount'] < 0 && $this->record->points < abs((int) $data['amount'])) {
                    throw ValidationException::withMessages(['data.amount' => 'El usuario no tiene suficientes puntos.']);
                }
                app(AdminUserController::class)->addPoints(Request::create('/', 'POST', $data), $this->record);
                $this->record->refresh();
            }),
            Action::make('adjustWallet')->label('Ajustar monedero')->requiresConfirmation()->schema([
                TextInput::make('amount')->label('Cantidad')->numeric()->required()->notIn([0]),
                TextInput::make('description')->label('Motivo')->required()->maxLength(255),
            ])->action(function (array $data): void {
                $this->record->refresh();
                if ((float) $data['amount'] < 0 && $this->record->wallet_balance < abs((float) $data['amount'])) {
                    throw ValidationException::withMessages(['data.amount' => 'El usuario no tiene saldo suficiente.']);
                }
                app(AdminUserController::class)->adjustWallet(Request::create('/', 'POST', $data), $this->record);
                $this->record->refresh();
            }),
        ];
    }
}
