<?php
namespace App\Filament\Resources\LicenseResource\Pages;

use App\Filament\Resources\LicenseResource;
use App\Filament\Support\DigitalInventoryImport;
use App\Http\Controllers\Admin\AdminLicenseController;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Http\Request;
use Filament\Notifications\Notification;

class ListLicenses extends ListRecords
{
    protected static string $resource = LicenseResource::class;

    public function getSubheading(): ?string
    {
        return 'Consulta licencias y cuentas, controla su estado y gestiona las asignaciones.';
    }

    protected function getHeaderActions(): array
    {
        $products = fn () => Product::orderBy('name')->pluck('name', 'id')->all();
        return [
            Action::make('import')->label('Importar licencias o cuentas')->icon('heroicon-o-arrow-down-tray')->modalDescription('Selecciona un producto y el tipo de entrega.')->schema([
                Select::make('product_id')->label('Producto')->options($products)->searchable()->required(),
                ...DigitalInventoryImport::fields(),
            ])->action(function (array $data): void {
                $result = DigitalInventoryImport::import(Product::findOrFail($data['product_id']), $data, notifyWaitlist: true);
                Notification::make()->title("Importadas: {$result['imported']} · Omitidas: {$result['skipped']}")->success()->send();
            }),
            Action::make('export')->label('Exportar CSV')->color('gray')->icon('heroicon-o-arrow-up-tray')->modalDescription('El archivo incluirá las claves seleccionadas. Guárdalo en un lugar seguro.')->schema([
                Select::make('status')->label('Estado')->options(LicenseResource::STATUSES),
                Select::make('product_id')->label('Producto')->options($products)->searchable(),
            ])->action(fn (array $data) => app(AdminLicenseController::class)->export(Request::create('/', 'GET', array_filter($data)))),
        ];
    }
}
