<?php

namespace App\Filament\Resources\BadgeResource\Pages;

use App\Filament\Resources\BadgeResource;
use App\Models\Badge;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListBadges extends ListRecords
{
    protected static string $resource = BadgeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('seedDefaults')
                ->label('Agregar insignias sugeridas')
                ->icon('heroicon-o-sparkles')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Se crearán las insignias recomendadas que aún no existan.')
                ->action(function (): void {
                    $defaults = [
                        ['name' => 'Más vendido', 'color' => 'orange', 'icon' => 'fa-solid fa-fire', 'is_active' => true],
                        ['name' => 'Oferta Flash', 'color' => 'red', 'icon' => 'fa-solid fa-bolt', 'is_active' => true],
                        ['name' => 'Nuevo', 'color' => 'green', 'icon' => 'fa-solid fa-rocket', 'is_active' => true],
                        ['name' => 'Entrega Inmediata', 'color' => 'blue', 'icon' => 'fa-solid fa-clock', 'is_active' => true],
                        ['name' => 'Garantía Total', 'color' => 'green', 'icon' => 'fa-solid fa-shield-halved', 'is_active' => true],
                        ['name' => 'Recomendado', 'color' => 'purple', 'icon' => 'fa-solid fa-award', 'is_active' => true],
                        ['name' => 'Top Ventas', 'color' => 'yellow', 'icon' => 'fa-solid fa-trophy', 'is_active' => true],
                        ['name' => 'Exclusivo', 'color' => 'orange', 'icon' => 'fa-solid fa-gem', 'is_active' => true],
                    ];

                    $created = 0;
                    foreach ($defaults as $badge) {
                        if (! Badge::where('name', $badge['name'])->exists()) {
                            Badge::create($badge);
                            $created++;
                        }
                    }

                    Notification::make()
                        ->title($created > 0 ? "Se agregaron {$created} insignias." : 'Todas las insignias sugeridas ya existen.')
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
