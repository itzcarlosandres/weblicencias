<?php
namespace App\Filament\Resources;

use App\Filament\Resources\LicenseResource\Pages\ListLicenses;
use App\Http\Controllers\Admin\AdminLicenseController;
use App\Models\License;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\User;
use App\Services\LicenseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Mail\LicenseManuallyAssignedMail;
use UnitEnum;

class LicenseResource extends Resource
{
    protected static ?string $model = License::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';
    protected static string|UnitEnum|null $navigationGroup = 'Ventas';
    protected static ?string $modelLabel = 'licencia';
    protected static ?string $pluralModelLabel = 'licencias';
    protected static ?string $navigationLabel = 'Licencias';
    public const STATUSES = ['available' => 'Disponible', 'sold' => 'Vendida', 'used' => 'Usada', 'expired' => 'Vencida'];

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('product.name')->label('Producto')->searchable()->sortable()->weight('bold'),
            TextColumn::make('delivery_type')->label('Tipo')->formatStateUsing(fn (string $state) => $state === 'account' ? 'Cuenta' : 'Licencia')->badge(),
            TextColumn::make('key')->label('Clave')->formatStateUsing(fn (string $state, License $record) => $record->delivery_type === 'account' ? 'Cuenta protegida' : $state)
                ->copyable(fn (License $record) => $record->delivery_type !== 'account')->limit(36),
            TextColumn::make('status')->label('Estado')->formatStateUsing(fn (string $state) => self::STATUSES[$state] ?? $state)->badge(),
            TextColumn::make('buyer.email')->label('Comprador')->placeholder('—'),
            TextColumn::make('order.order_number')->label('Pedido')->placeholder('—'),
            TextColumn::make('sold_at')->label('Vendida')->dateTime()->placeholder('—'),
        ])->filters([
            SelectFilter::make('status')->label('Estado')->options(self::STATUSES),
            SelectFilter::make('delivery_type')->label('Tipo')->options(['license' => 'Licencia', 'account' => 'Cuenta']),
            SelectFilter::make('product')->label('Producto')->relationship('product', 'name')->searchable()->preload(),
        ])->defaultSort('created_at', 'desc')->emptyStateHeading('No hay licencias registradas')
          ->emptyStateDescription('Importa claves para empezar a gestionar las entregas digitales.')
          ->recordActions([
            Action::make('assign')->label('Asignar')->visible(fn (License $record) => $record->status === 'available')->requiresConfirmation()
                ->schema([TextInput::make('email')->label('Correo del comprador')->email()->required(), Toggle::make('send_email')->label('Enviar aviso por correo')->default(false)])
                ->action(function (License $record, array $data): void {
                    $user = User::where('email', $data['email'])->first();
                    if ($record->delivery_type === 'account' && ! $user) throw ValidationException::withMessages(['data.email' => 'La cuenta requiere un cliente registrado.']);
                    DB::transaction(function () use ($record, $user): void {
                        $product = \App\Models\Product::whereKey($record->product_id)->lockForUpdate()->firstOrFail();
                        $changed = License::whereKey($record->id)->where('status', 'available')->update(['status' => 'sold', 'sold_at' => now(), 'buyer_id' => $user?->id]);
                        if (! $changed) throw ValidationException::withMessages(['data.email' => 'La licencia ya no está disponible.']);
                        $product->update(['stock' => app(LicenseService::class)->getAvailableCount($product)]);
                    }, 3);
                    if ($data['send_email'] ?? false) Mail::to($data['email'])->queue(new LicenseManuallyAssignedMail($record->fresh()));
                }),
            DeleteAction::make()->visible(fn (License $record) => $record->status === 'available')
                ->using(function (License $record): bool {
                    DB::transaction(function () use ($record): void {
                        $product = \App\Models\Product::whereKey($record->product_id)->lockForUpdate()->firstOrFail();
                        $deleted = License::whereKey($record->id)->where('status', 'available')->delete();
                        if (! $deleted) throw ValidationException::withMessages(['record' => 'La licencia ya no está disponible.']);
                        $product->update(['stock' => app(LicenseService::class)->getAvailableCount($product)]);
                    });
                    return true;
                }),
        ]);
    }

    public static function getPages(): array { return ['index' => ListLicenses::route('/')]; }
}
