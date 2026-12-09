<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

class Referrals extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Referidos';
    protected static ?string $navigationLabel = 'Referidos';
    protected static bool $shouldRegisterNavigation = false;
    protected static string|UnitEnum|null $navigationGroup = 'Clientes';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';
    protected string $view = 'filament.pages.referrals';

    public function table(Table $table): Table
    {
        return $table->query(User::query()->whereHas('referredUsers')->withCount('referredUsers'))
            ->columns([
                TextColumn::make('name')->label('Usuario')->searchable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('referral_code')->label('Código')->placeholder('—'),
                TextColumn::make('referred_users_count')->label('Referidos')->sortable(),
                TextColumn::make('points')->label('Puntos')->numeric(),
                TextColumn::make('created_at')->label('Registro')->date(),
            ])->defaultSort('referred_users_count', 'desc');
    }
}
