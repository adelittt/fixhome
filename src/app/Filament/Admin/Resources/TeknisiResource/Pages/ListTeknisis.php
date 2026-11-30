<?php

namespace App\Filament\Admin\Resources\TeknisiResource\Pages;

use App\Filament\Admin\Resources\TeknisiResource;
use App\Services\TeknisiCatalogService;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTeknisis extends ListRecords
{
    protected static string $resource = TeknisiResource::class;

    public function mount(): void
    {
        TeknisiCatalogService::ensureSeeded();
        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
