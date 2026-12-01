<?php
namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\EditCoupon;
use App\Filament\Resources\CouponResource\Pages\ListCoupons;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';
    protected static string|UnitEnum|null $navigationGroup = 'Ventas';
    protected static ?string $modelLabel = 'cupón';
    protected static ?string $pluralModelLabel = 'cupones';
    protected static ?string $navigationLabel = 'Cupones';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Código')->required()->maxLength(50)->unique(ignoreRecord: true),
            Select::make('type')->label('Tipo')->options(['percentage' => 'Porcentaje', 'fixed' => 'Monto fijo'])->required(),
            TextInput::make('value')->label('Descuento')->numeric()->minValue(0)->required(),
            TextInput::make('min_amount')->label('Monto mínimo')->numeric()->minValue(0),
            TextInput::make('max_discount')->label('Descuento máximo')->numeric()->minValue(0),
            TextInput::make('max_uses')->label('Límite de usos')->numeric()->integer()->minValue(0),
            DatePicker::make('expires_at')->label('Fecha de vencimiento'),
            Toggle::make('is_active')->label('Activo')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Código')->searchable()->sortable(),
            TextColumn::make('type')->label('Tipo')->formatStateUsing(fn (string $state) => $state === 'percentage' ? 'Porcentaje' : 'Monto fijo'),
            TextColumn::make('value')->label('Valor'),
            TextColumn::make('used_count')->label('Usos'),
            TextColumn::make('max_uses')->label('Límite')->placeholder('Sin límite'),
            TextColumn::make('expires_at')->label('Vencimiento')->date()->placeholder('Sin vencimiento'),
            IconColumn::make('is_active')->label('Activo')->boolean(),
        ])->defaultSort('created_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCoupons::route('/'), 'create' => CreateCoupon::route('/create'), 'edit' => EditCoupon::route('/{record}/edit')];
    }
}
