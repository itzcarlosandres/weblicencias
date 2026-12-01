<?php
namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\UserResource\Pages\ViewUser;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static string|UnitEnum|null $navigationGroup = 'Clientes';
    protected static ?string $modelLabel = 'usuario';
    protected static ?string $pluralModelLabel = 'usuarios';
    protected static ?string $navigationLabel = 'Usuarios';

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
            TextColumn::make('email')->label('Correo')->searchable(),
            TextColumn::make('points')->label('Puntos')->numeric(),
            TextColumn::make('wallet_balance')->label('Monedero')->formatStateUsing(fn ($state) => currency_format($state)),
            TextColumn::make('created_at')->label('Registro')->date()->sortable(),
        ])->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del cliente')->schema([
                TextEntry::make('name')->label('Nombre'), TextEntry::make('email')->label('Correo'),
                TextEntry::make('phone')->label('Teléfono')->placeholder('—'), TextEntry::make('points')->label('Puntos'),
                TextEntry::make('wallet_balance')->label('Monedero')->formatStateUsing(fn ($state) => currency_format($state)),
                TextEntry::make('created_at')->label('Registro')->dateTime(),
            ])->columns(2),
            Section::make('Pedidos')->schema([
                RepeatableEntry::make('orders')->label('')->schema([
                    TextEntry::make('order_number')->label('Pedido'), TextEntry::make('status_label')->label('Estado'),
                    TextEntry::make('total')->label('Total')->formatStateUsing(fn ($state) => currency_format($state)),
                    TextEntry::make('created_at')->label('Fecha')->dateTime(),
                ])->columns(2),
            ]),
            Section::make('Movimientos de puntos')->schema([
                RepeatableEntry::make('pointTransactions')->label('')->state(fn (User $record) => $record->pointTransactions()->latest()->limit(10)->get())->schema([
                    TextEntry::make('description')->label('Descripción'), TextEntry::make('points')->label('Puntos'),
                    TextEntry::make('created_at')->label('Fecha')->dateTime(),
                ])->columns(2),
            ]),
        ]);
    }

    public static function getPages(): array { return ['index' => ListUsers::route('/'), 'view' => ViewUser::route('/{record}')]; }
}
