<?php

namespace App\Filament\Resources\LoadBalancerResource\Pages;

use App\Filament\Resources\LoadBalancerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLoadBalancer extends EditRecord
{
    protected static string $resource = LoadBalancerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
