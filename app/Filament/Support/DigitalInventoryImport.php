<?php

namespace App\Filament\Support;

use App\Mail\ProductInStockMail;
use App\Models\Product;
use App\Models\Waitlist;
use App\Services\LicenseService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class DigitalInventoryImport
{
    public static function fields(): array
    {
        return [
            Select::make('delivery_type')->label('Tipo de entrega')->options(['license' => 'Licencia', 'account' => 'Cuenta'])
                ->default('license')->required()->live(),
            Textarea::make('licenses')->label('Claves de licencia')->helperText('Una clave por línea.')->rows(8)
                ->visible(fn (Get $get) => ($get('delivery_type') ?? 'license') === 'license')
                ->required(fn (Get $get) => ($get('delivery_type') ?? 'license') === 'license'),
            Textarea::make('accounts')->label('Cuentas en CSV')->helperText('Una cuenta por línea: usuario,contraseña. Si un campo contiene comas, enciérralo entre comillas dobles.')->rows(8)
                ->visible(fn (Get $get) => $get('delivery_type') === 'account')
                ->required(fn (Get $get) => $get('delivery_type') === 'account'),
        ];
    }

    public static function import(Product $product, array $data, bool $notifyWaitlist = false): array
    {
        $service = app(LicenseService::class);
        $type = $data['delivery_type'] ?? 'license';
        if ($product->licenses()->where('delivery_type', '!=', $type)->exists()) {
            throw ValidationException::withMessages(['data.delivery_type' => 'Este producto ya tiene inventario de otro tipo. Usa productos separados para claves y cuentas.']);
        }
        if ($type === 'account') {
            $result = $service->importAccounts($product, $data['accounts']);
        } else {
            $keys = preg_split('/\R/u', $data['licenses']);
            $imported = $service->importLicenses($product, $keys);
            $result = ['imported' => $imported, 'skipped' => count(array_filter($keys, fn ($key) => trim($key) !== '')) - $imported];
        }
        if ($notifyWaitlist && $result['imported'] > 0) {
            foreach (Waitlist::where('product_id', $product->id)->get() as $entry) {
                Mail::to($entry->email)->queue(new ProductInStockMail($product));
                $entry->delete();
            }
        }
        return $result;
    }
}
