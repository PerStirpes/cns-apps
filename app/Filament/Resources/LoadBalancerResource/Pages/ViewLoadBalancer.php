<?php

namespace App\Filament\Resources\LoadBalancerResource\Pages;

use App\Filament\Resources\LoadBalancerResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewLoadBalancer extends ViewRecord
{
    protected static string $resource = LoadBalancerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
