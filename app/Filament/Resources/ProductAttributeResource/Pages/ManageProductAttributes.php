<?php
namespace App\Filament\Resources\ProductAttributeResource\Pages;
use App\Filament\Resources\ProductAttributeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
class ManageProductAttributes extends ManageRecords
{
    protected static string $resource = ProductAttributeResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()]; }
}
