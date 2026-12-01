<?php
namespace App\Filament\Resources\BrandResource\Pages;
use App\Filament\Resources\BrandResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;
class EditBrand extends EditRecord
{
    protected static string $resource = BrandResource::class;
    protected function mutateFormDataBeforeSave(array $data): array { $data['slug'] = Str::slug($data['name']); return $data; }
    protected function getHeaderActions(): array { return [DeleteAction::make()]; }
}
