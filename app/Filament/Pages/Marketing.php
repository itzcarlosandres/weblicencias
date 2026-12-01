<?php
namespace App\Filament\Pages;

use App\Mail\MarketingEmail;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Mail;
use UnitEnum;

class Marketing extends Page
{
    protected static ?string $title = 'Campañas de correo';
    protected static ?string $navigationLabel = 'Marketing';
    protected static string|UnitEnum|null $navigationGroup = 'Contenido';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';
    protected string $view = 'filament.pages.marketing';

    protected function getHeaderActions(): array
    {
        return [Action::make('send')->label('Preparar campaña')->icon('heroicon-o-paper-airplane')
            ->modalHeading('Preparar y enviar campaña')->modalDescription('Confirma el contenido y los destinatarios antes de enviar. Esta acción enviará correos reales.')
            ->modalSubmitActionLabel('Confirmar envío')
            ->schema([
                Select::make('recipients')->label('Destinatarios')->options(['all' => 'Todos los usuarios', 'selected' => 'Usuarios seleccionados'])->required()->default('all')->live(),
                Select::make('user_ids')->label('Usuarios')->options(fn () => User::orderBy('name')->get()->mapWithKeys(fn ($user) => [$user->id => $user->name.' · '.$user->email])->all())->multiple()->searchable()->visible(fn ($get) => $get('recipients') === 'selected')->required(fn ($get) => $get('recipients') === 'selected'),
                TextInput::make('subject')->label('Asunto')->required()->maxLength(255),
                TextInput::make('title')->label('Título del correo')->required()->maxLength(255),
                Textarea::make('content')->label('Mensaje')->required()->rows(7),
                TextInput::make('button_text')->label('Texto del botón')->maxLength(50),
                TextInput::make('button_url')->label('URL del botón')->url()->maxLength(255),
            ])->action(function (array $data): void {
                $query = User::query();
                if ($data['recipients'] === 'selected') $query->whereKey($data['user_ids']);
                $sent = 0; $failed = 0;
                foreach ($query->cursor() as $user) {
                    try {
                        Mail::to($user->email)->send(new MarketingEmail($data['subject'], $data['title'], $data['content'], $data['button_text'] ?? null, $data['button_url'] ?? null));
                        $sent++;
                    } catch (\Throwable $exception) {
                        report($exception); $failed++;
                    }
                }
                $notification = Notification::make()->title("Campaña finalizada: {$sent} enviados, {$failed} fallidos");
                ($failed ? $notification->warning() : $notification->success())->send();
            })];
    }
}
