<?php
namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages\ListReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static string|UnitEnum|null $navigationGroup = 'Clientes';
    protected static ?string $modelLabel = 'reseña';
    protected static ?string $pluralModelLabel = 'reseñas';
    protected static ?string $navigationLabel = 'Reseñas';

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
            TextColumn::make('user.name')->label('Cliente')->searchable(),
            TextColumn::make('product.name')->label('Producto')->searchable(),
            TextColumn::make('rating')->label('Valoración')->suffix(' / 5'),
            TextColumn::make('comment')->label('Comentario')->wrap(),
            ImageColumn::make('image')->label('Imagen')->disk('public'),
            IconColumn::make('is_approved')->label('Aprobada')->boolean(),
            TextColumn::make('created_at')->label('Fecha')->dateTime(),
        ])->filters([TernaryFilter::make('is_approved')->label('Aprobación')])
            ->defaultSort('created_at', 'desc')->recordActions([
                Action::make('approve')->label('Aprobar')->visible(fn (Review $record) => ! $record->is_approved)->action(fn (Review $record) => $record->update(['is_approved' => true])),
                Action::make('unapprove')->label('Ocultar')->visible(fn (Review $record) => $record->is_approved)->action(fn (Review $record) => $record->update(['is_approved' => false])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array { return ['index' => ListReviews::route('/')]; }
}
