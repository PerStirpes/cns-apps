<?php

namespace App\Filament\Resources\WanCircuitResource\Pages;

use App\Filament\Resources\WanCircuitResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewWanCircuit extends ViewRecord
{
    protected static string $resource = WanCircuitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
