<?php
namespace App\Filament\Resources;

use App\Models\Blacklist;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class BlacklistResource extends Resource
{
    protected static ?string $model = Blacklist::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';
    protected static string|UnitEnum|null $navigationGroup = 'Clientes';
    protected static ?string $modelLabel = 'registro de bloqueo';
    protected static ?string $pluralModelLabel = 'lista negra';
    protected static ?string $navigationLabel = 'Lista negra';
    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label('Tipo')->options(['ip' => 'IP', 'country' => 'País'])->required(),
            TextInput::make('value')->label('Valor')->required()->maxLength(255),
            TextInput::make('reason')->label('Motivo')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('type')->label('Tipo')->formatStateUsing(fn (string $state) => $state === 'ip' ? 'IP' : 'País'),
            TextColumn::make('value')->label('Valor')->searchable(),
            TextColumn::make('reason')->label('Motivo')->placeholder('—'),
            TextColumn::make('created_at')->label('Fecha')->dateTime(),
        ])->filters([SelectFilter::make('type')->label('Tipo')->options(['ip' => 'IP', 'country' => 'País'])])
            ->defaultSort('created_at', 'desc')
            ->recordActions([DeleteAction::make()->after(fn () => Cache::forget('blacklisted_ips'))]);
    }

    public static function getPages(): array { return []; }
}
