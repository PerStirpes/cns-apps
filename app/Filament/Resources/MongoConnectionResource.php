<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MongoConnectionResource\Pages;
use App\Models\MongoConnection;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class MongoConnectionResource extends Resource
{
    protected static ?string $model = MongoConnection::class;

    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';

    protected static ?string $navigationLabel = 'MongoDB Connections';

    protected static ?string $navigationGroup = 'Database Tools';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Connection Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g., Production MongoDB'),
                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->placeholder('Describe this connection')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Enable this connection for use'),
                    ])->columns(2),

                Forms\Components\Section::make('Server Configuration')
                    ->schema([
                        Forms\Components\TextInput::make('host')
                            ->required()
                            ->placeholder('localhost or mongodb.example.com')
                            ->helperText('Hostname or IP address of MongoDB server'),
                        Forms\Components\TextInput::make('port')
                            ->numeric()
                            ->default(27017)
                            ->required()
                            ->placeholder('27017'),
                        Forms\Components\TextInput::make('database')
                            ->required()
                            ->placeholder('e.g., cns_apps')
                            ->helperText('Default database to connect to'),
                    ])->columns(3),

                Forms\Components\Section::make('Authentication')
                    ->schema([
                        Forms\Components\TextInput::make('username')
                            ->placeholder('MongoDB username')
                            ->autocomplete('off'),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->placeholder('MongoDB password')
                            ->autocomplete('new-password')
                            ->dehydrated(fn ($state) => filled($state))
                            ->helperText('Leave blank to keep existing password'),
                        Forms\Components\TextInput::make('auth_database')
                            ->placeholder('admin')
                            ->default('admin')
                            ->helperText('Database to authenticate against (usually "admin")'),
                    ])->columns(3),

                Forms\Components\Section::make('Advanced Options')
                    ->schema([
                        Forms\Components\KeyValue::make('options')
                            ->keyLabel('Option')
                            ->valueLabel('Value')
                            ->helperText('Additional connection options (e.g., ssl => true, replicaSet => rs0)')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),

                Forms\Components\Section::make('Metadata')
                    ->schema([
                        Forms\Components\KeyValue::make('metadata')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(),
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
                Tables\Columns\TextColumn::make('host')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('port')
                    ->sortable(),
                Tables\Columns\TextColumn::make('database')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_connected_at')
                    ->label('Last Connected')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Connections')
                    ->placeholder('All connections')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),
            ])
            ->actions([
                Tables\Actions\Action::make('test')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (MongoConnection $record) {
                        if ($record->testConnection()) {
                            Notification::make()
                                ->title('Connection successful')
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Connection failed')
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMongoConnections::route('/'),
            'create' => Pages\CreateMongoConnection::route('/create'),
            'view' => Pages\ViewMongoConnection::route('/{record}'),
            'edit' => Pages\EditMongoConnection::route('/{record}/edit'),
        ];
    }
}
