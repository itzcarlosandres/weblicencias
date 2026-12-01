<?php
namespace App\Filament\Resources\BlacklistResource\Pages;
use App\Filament\Resources\BlacklistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Cache;
class ManageBlacklist extends ManageRecords
{
    protected static string $resource = BlacklistResource::class;
    protected function getHeaderActions(): array { return [CreateAction::make()->after(fn () => Cache::forget('blacklisted_ips'))]; }
}
