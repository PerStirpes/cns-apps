<?php

namespace App\Filament\Resources\WanCircuitResource\Pages;

use App\Filament\Resources\WanCircuitResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWanCircuit extends EditRecord
{
    protected static string $resource = WanCircuitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
