<?php

namespace App\Filament\Resources\ReportResource\Pages;

use App\Filament\Resources\ReportResource;
use App\Models\Report;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;

class RunReport extends Page
{
    protected static string $resource = ReportResource::class;

    protected static string $view = 'filament.resources.report-resource.pages.run-report';

    public Report $record;

    public $results = [];
    public $error = null;

    public function mount(): void
    {
        $this->executeReport();
    }

    protected function executeReport(): void
    {
        try {
            // Parse query and replace parameters
            $query = $this->record->query;
            $parameters = $this->record->parameters ?? [];

            // Simple parameter replacement for demonstration
            foreach ($parameters as $key => $value) {
                $query = str_replace(":$key", "'$value'", $query);
            }

            // Execute query (simplified for demonstration)
            $this->results = DB::select($query);

        } catch (\Exception $e) {
            $this->error = $e->getMessage();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('back')
                ->label('Back to Reports')
                ->url(ReportResource::getUrl('index'))
                ->icon('heroicon-o-arrow-left'),
            \Filament\Actions\Action::make('export_csv')
                ->label('Export CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('exportCsv')
                ->disabled(empty($this->results)),
        ];
    }

    public function exportCsv()
    {
        // TODO: Implement CSV export
        $this->notify('success', 'CSV export will be implemented');
    }
}
