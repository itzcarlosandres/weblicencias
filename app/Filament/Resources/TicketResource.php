<?php
namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages\ListTickets;
use App\Filament\Resources\TicketResource\Pages\ViewTicket;
use App\Models\Ticket;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-lifebuoy';
    protected static string|UnitEnum|null $navigationGroup = 'Clientes';
    protected static ?string $modelLabel = 'ticket';
    protected static ?string $pluralModelLabel = 'tickets de soporte';
    protected static ?string $navigationLabel = 'Tickets de soporte';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('ticket_number')->label('Número')->searchable(),
            TextColumn::make('subject')->label('Asunto')->searchable(),
            TextColumn::make('user.name')->label('Cliente')->searchable(),
            TextColumn::make('status_label')->label('Estado')->badge(),
            TextColumn::make('priority')->label('Prioridad'),
            TextColumn::make('created_at')->label('Fecha')->dateTime(),
        ])->filters([SelectFilter::make('status')->label('Estado')->options(['open' => 'Abierto', 'answered' => 'Respondido', 'closed' => 'Cerrado'])])
            ->defaultSort('created_at', 'desc')->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ticket')->schema([
                TextEntry::make('ticket_number')->label('Número'),
                TextEntry::make('subject')->label('Asunto'),
                TextEntry::make('user.name')->label('Cliente'),
                TextEntry::make('order.order_number')->label('Pedido')->placeholder('—'),
                TextEntry::make('status_label')->label('Estado'),
                TextEntry::make('priority')->label('Prioridad'),
            ])->columns(2),
            Section::make('Conversación')->schema([
                RepeatableEntry::make('messages')->label('')->schema([
                    TextEntry::make('user.name')->label('Autor'),
                    TextEntry::make('created_at')->label('Fecha')->dateTime(),
                    TextEntry::make('message')->label('Mensaje')->columnSpanFull(),
                    TextEntry::make('attachment')->label('Adjunto')->placeholder('—'),
                ])->columns(2),
            ]),
        ]);
    }

    public static function getPages(): array { return ['index' => ListTickets::route('/'), 'view' => ViewTicket::route('/{record}')]; }
}
