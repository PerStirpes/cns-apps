<?php

namespace App\Filament\Pages;

use App\Models\MongoConnection;
use Filament\Pages\Page;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;

class MongoQueryBuilder extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-command-line';

    protected static string $view = 'filament.pages.mongo-query-builder';

    protected static ?string $navigationGroup = 'Database Tools';

    protected static ?string $navigationLabel = 'Query Builder';

    protected static ?int $navigationSort = 3;

    public ?int $selectedConnection = null;
    public ?string $selectedCollection = null;
    public string $queryJson = '';
    public string $projectionJson = '';
    public string $sortJson = '';
    public ?int $limit = 100;
    public array $results = [];
    public ?string $error = null;
    public ?float $executionTime = null;

    public function mount(): void
    {
        $this->form->fill([
            'queryJson' => '{}',
            'projectionJson' => '{}',
            'sortJson' => '{}',
            'limit' => 100,
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('selectedConnection')
                ->label('MongoDB Connection')
                ->options(MongoConnection::active()->pluck('name', 'id'))
                ->placeholder('Select a connection')
                ->required()
                ->reactive(),
            Select::make('selectedCollection')
                ->label('Collection')
                ->placeholder('Enter collection name')
                ->searchable()
                ->required()
                ->options(function () {
                    // TODO: Load actual collections from MongoDB
                    return [
                        'users' => 'users',
                        'orders' => 'orders',
                        'products' => 'products',
                        'logs' => 'logs',
                    ];
                }),
        ];
    }

    public function executeQuery(): void
    {
        $this->error = null;
        $this->results = [];
        $this->executionTime = null;

        // Validate connection and collection
        if (!$this->selectedConnection || !$this->selectedCollection) {
            Notification::make()
                ->title('Please select a connection and collection')
                ->warning()
                ->send();
            return;
        }

        // Validate JSON
        $query = $this->validateJson($this->queryJson, 'Query');
        if ($query === null) return;

        $projection = $this->validateJson($this->projectionJson, 'Projection');
        if ($projection === null) return;

        $sort = $this->validateJson($this->sortJson, 'Sort');
        if ($sort === null) return;

        try {
            $startTime = microtime(true);

            // TODO: Implement actual MongoDB query execution
            // For now, return mock data
            $this->results = [
                [
                    '_id' => '507f1f77bcf86cd799439011',
                    'name' => 'Sample Result 1',
                    'status' => 'active',
                    'created_at' => '2025-11-15 10:00:00',
                ],
                [
                    '_id' => '507f1f77bcf86cd799439012',
                    'name' => 'Sample Result 2',
                    'status' => 'active',
                    'created_at' => '2025-11-15 11:00:00',
                ],
            ];

            $this->executionTime = round((microtime(true) - $startTime) * 1000, 2);

            Notification::make()
                ->title('Query executed successfully')
                ->body(count($this->results) . ' documents returned in ' . $this->executionTime . 'ms')
                ->success()
                ->send();

        } catch (\Exception $e) {
            $this->error = $e->getMessage();

            Notification::make()
                ->title('Query execution failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    protected function validateJson(string $json, string $fieldName): ?array
    {
        if (empty($json)) {
            return [];
        }

        $decoded = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error = "$fieldName JSON is invalid: " . json_last_error_msg();

            Notification::make()
                ->title("Invalid $fieldName JSON")
                ->body(json_last_error_msg())
                ->danger()
                ->send();

            return null;
        }

        return $decoded;
    }

    public function clearQuery(): void
    {
        $this->queryJson = '{}';
        $this->projectionJson = '{}';
        $this->sortJson = '{}';
        $this->limit = 100;
        $this->results = [];
        $this->error = null;
        $this->executionTime = null;
    }

    public function loadSampleQuery(): void
    {
        $this->queryJson = json_encode([
            'status' => 'active',
            'created_at' => ['$gte' => '2025-01-01']
        ], JSON_PRETTY_PRINT);

        $this->projectionJson = json_encode([
            '_id' => 1,
            'name' => 1,
            'status' => 1,
            'created_at' => 1
        ], JSON_PRETTY_PRINT);

        $this->sortJson = json_encode([
            'created_at' => -1
        ], JSON_PRETTY_PRINT);

        $this->limit = 50;

        Notification::make()
            ->title('Sample query loaded')
            ->success()
            ->send();
    }

    public function exportResults(): void
    {
        if (empty($this->results)) {
            Notification::make()
                ->title('No results to export')
                ->warning()
                ->send();
            return;
        }

        // TODO: Implement actual export
        Notification::make()
            ->title('Export functionality will be implemented')
            ->info()
            ->send();
    }
}
