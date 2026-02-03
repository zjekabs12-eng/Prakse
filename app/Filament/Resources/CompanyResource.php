<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyResource\Pages;
use App\Models\Company;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Support\Str;
use App\Models\Company as CompanyModel;
use App\Filament\Exports\CompanyExporter;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationLabel = 'Companies';
    protected static ?string $pluralModelLabel = 'Companies';
    protected static ?string $modelLabel = 'Company';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Name')
                ->required(),

            Forms\Components\TextInput::make('regcode')
                ->label('Regcode')
                ->required()
                ->unique(
                    table: Company::class,
                    column: 'regcode',
                    ignoreRecord: true
                ),

            Forms\Components\TextInput::make('type')
                ->label('Type'),

            Forms\Components\DatePicker::make('registered')
                ->label('Registered'),

            Forms\Components\DatePicker::make('terminated')
                ->label('Terminated')
                ->visible(fn (callable $get) => (bool) $get('closed'))
                ->reactive(),

            Forms\Components\Checkbox::make('closed')
                ->label('Closed')
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set) {
                    if (! $state) {
                        $set('terminated', null);
                    }
                }),

            Forms\Components\TextInput::make('address')
                ->label('Address'),

            Forms\Components\TextInput::make('city')
                ->label('City'),

            Forms\Components\TextInput::make('region')
                ->label('Region'),

            Forms\Components\TextInput::make('index')
                ->label('Index'),

            // category field removed
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('regcode')
                    ->label('Regcode')
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Type'),

                Tables\Columns\TextColumn::make('registered')
                    ->label('Registered')
                    ->date(),

                Tables\Columns\IconColumn::make('closed')
                    ->label('Closed')
                    ->boolean(),

                // category column removed

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                // category filter removed
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(fn (): array => CompanyModel::query()->distinct()->pluck('type', 'type')->filter()->toArray()),
                TernaryFilter::make('closed')->label('Closed'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Tables\Actions\ExportAction::make()->exporter(CompanyExporter::class),
                Tables\Actions\ImportAction::make()->importer(\App\Filament\Imports\CompanyImporter::class),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }
}
