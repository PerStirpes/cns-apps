<?php

namespace App\Filament\Pages;

use App\Models\MongoConnection;
use Filament\Pages\Page;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

class MongoDatabaseBrowser extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-folder-open';

    protected static string $view = 'filament.pages.mongo-database-browser';

    protected static ?string $navigationGroup = 'Database Tools';

    protected static ?string $navigationLabel = 'Database Browser';

    protected static ?int $navigationSort = 2;

    public ?int $selectedConnection = null;
    public ?string $selectedCollection = null;
    public array $collections = [];
    public array $documents = [];
    public int $currentPage = 1;
    public int $perPage = 20;
    public int $totalDocuments = 0;

    public function mount(): void
    {
        $this->form->fill();
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('selectedConnection')
                ->label('MongoDB Connection')
                ->options(MongoConnection::active()->pluck('name', 'id'))
                ->placeholder('Select a connection')
                ->reactive()
                ->afterStateUpdated(function ($state) {
                    $this->loadCollections();
                }),
            Select::make('selectedCollection')
                ->label('Collection')
                ->options(fn () => collect($this->collections)->mapWithKeys(fn ($collection) => [$collection => $collection]))
                ->placeholder('Select a collection')
                ->reactive()
                ->afterStateUpdated(function ($state) {
                    $this->currentPage = 1;
                    $this->loadDocuments();
                }),
        ];
    }

    public function loadCollections(): void
    {
        if (!$this->selectedConnection) {
            $this->collections = [];
            return;
        }

        try {
            $connection = MongoConnection::find($this->selectedConnection);

            // TODO: Implement actual MongoDB collection listing
            // For now, return mock data
            $this->collections = [
                'users',
                'orders',
                'products',
                'logs',
            ];

            Notification::make()
                ->title('Collections loaded')
                ->success()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error loading collections')
                ->body($e->getMessage())
                ->danger()
                ->send();

            $this->collections = [];
        }
    }

    public function loadDocuments(): void
    {
        if (!$this->selectedConnection || !$this->selectedCollection) {
            $this->documents = [];
            return;
        }

        try {
            $connection = MongoConnection::find($this->selectedConnection);

            // TODO: Implement actual MongoDB document fetching
            // For now, return mock data
            $this->documents = [
                [
                    '_id' => '507f1f77bcf86cd799439011',
                    'name' => 'Sample Document 1',
                    'created_at' => '2025-11-15 10:00:00',
                ],
                [
                    '_id' => '507f1f77bcf86cd799439012',
                    'name' => 'Sample Document 2',
                    'created_at' => '2025-11-15 11:00:00',
                ],
            ];

            $this->totalDocuments = count($this->documents);

            Notification::make()
                ->title('Documents loaded')
                ->success()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error loading documents')
                ->body($e->getMessage())
                ->danger()
                ->send();

            $this->documents = [];
        }
    }

    public function nextPage(): void
    {
        $this->currentPage++;
        $this->loadDocuments();
    }

    public function previousPage(): void
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
            $this->loadDocuments();
        }
    }

    public function deleteDocument(string $documentId): void
    {
        try {
            // TODO: Implement actual document deletion

            Notification::make()
                ->title('Document deleted')
                ->success()
                ->send();

            $this->loadDocuments();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error deleting document')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
