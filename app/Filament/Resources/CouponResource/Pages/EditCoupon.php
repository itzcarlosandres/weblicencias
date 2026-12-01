<?php
namespace App\Filament\Resources\CouponResource\Pages;
use App\Filament\Resources\CouponResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
class EditCoupon extends EditRecord
{
    protected static string $resource = CouponResource::class;
    protected function mutateFormDataBeforeSave(array $data): array { $data['code'] = strtoupper($data['code']); return $data; }
    protected function getHeaderActions(): array { return [DeleteAction::make()]; }
}
