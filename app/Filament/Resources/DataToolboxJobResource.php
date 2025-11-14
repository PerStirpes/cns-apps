<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DataToolboxJobResource\Pages;
use App\Filament\Resources\DataToolboxJobResource\RelationManagers;
use App\Models\DataToolboxJob;
use App\Jobs\ExecuteDataToolboxJob;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Notifications\Notification;

class DataToolboxJobResource extends Resource
{
    protected static ?string $model = DataToolboxJob::class;

    protected static ?string $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationLabel = 'Data Toolbox Jobs';

    protected static ?string $navigationGroup = 'Data Toolbox';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Job Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Fetch Cisco Devices'),
                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->placeholder('Describe what this job does...'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Enable or disable this job'),
                    ])->columns(1),

                Forms\Components\Section::make('Data Source Configuration')
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Database Type')
                            ->options([
                                'postgres' => 'PostgreSQL',
                                'mongodb' => 'MongoDB',
                            ])
                            ->required()
                            ->live()
                            ->default('postgres'),

                        // PostgreSQL Query
                        Forms\Components\Textarea::make('query')
                            ->label('SQL Query')
                            ->rows(5)
                            ->visible(fn (Forms\Get $get) => $get('type') === 'postgres')
                            ->helperText('Enter a SELECT query. Be careful with large result sets.')
                            ->placeholder('SELECT * FROM network_devices WHERE manufacturer = \'cisco\''),

                        // MongoDB Collection
                        Forms\Components\TextInput::make('collection')
                            ->label('Collection Name')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'mongodb')
                            ->placeholder('e.g., network_devices')
                            ->helperText('The MongoDB collection to query'),

                        Forms\Components\KeyValue::make('mongodb_filter')
                            ->label('MongoDB Filter')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'mongodb')
                            ->helperText('Leave empty to fetch all documents, or add filter criteria')
                            ->default([]),
                    ])->columns(1),

                Forms\Components\Section::make('Schedule Configuration')
                    ->schema([
                        Forms\Components\TextInput::make('cron_expression')
                            ->label('Cron Expression')
                            ->required()
                            ->default('*/5 * * * *')
                            ->helperText('Default: */5 * * * * (every 5 minutes). Examples: 0 * * * * (hourly), 0 0 * * * (daily)'),
                    ])->columns(1),

                Forms\Components\Section::make('Last Execution Status')
                    ->schema([
                        Forms\Components\Placeholder::make('last_run_at')
                            ->label('Last Run At')
                            ->content(fn (?DataToolboxJob $record) => $record?->last_run_at?->diffForHumans() ?? 'Never'),
                        Forms\Components\Placeholder::make('last_status')
                            ->label('Last Status')
                            ->content(fn (?DataToolboxJob $record) => $record?->last_status ?? 'pending'),
                        Forms\Components\Textarea::make('last_error')
                            ->label('Last Error Message')
                            ->disabled()
                            ->visible(fn (?DataToolboxJob $record) => !empty($record?->last_error)),
                    ])
                    ->columns(2)
                    ->hidden(fn (?DataToolboxJob $record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('type')
                    ->colors([
                        'primary' => 'postgres',
                        'success' => 'mongodb',
                    ]),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),
                Tables\Columns\BadgeColumn::make('last_status')
                    ->colors([
                        'danger' => 'failed',
                        'warning' => 'running',
                        'success' => 'success',
                        'secondary' => 'pending',
                    ]),
                Tables\Columns\TextColumn::make('last_run_at')
                    ->label('Last Run')
                    ->dateTime('M j, g:i A')
                    ->sortable()
                    ->since(),
                Tables\Columns\TextColumn::make('cron_expression')
                    ->label('Schedule')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'postgres' => 'PostgreSQL',
                        'mongodb' => 'MongoDB',
                    ]),
                Tables\Filters\SelectFilter::make('is_active')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ])
                    ->label('Status'),
            ])
            ->actions([
                Tables\Actions\Action::make('run')
                    ->label('Run Now')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->action(function (DataToolboxJob $record) {
                        ExecuteDataToolboxJob::dispatch($record->id);
                        Notification::make()
                            ->title('Job Dispatched')
                            ->body("Job '{$record->name}' has been dispatched to the queue.")
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Run Job Now?')
                    ->modalDescription('This will dispatch the job to the queue for immediate execution.')
                    ->modalSubmitActionLabel('Run Job'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('last_run_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SnapshotsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDataToolboxJobs::route('/'),
            'create' => Pages\CreateDataToolboxJob::route('/create'),
            'edit' => Pages\EditDataToolboxJob::route('/{record}/edit'),
        ];
    }
}
