<?php

namespace App\Filament\Imports;

use App\Models\Company;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

class CompanyImporter extends Importer
{
    protected static ?string $model = Company::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('regcode')
                ->rules(['max:255']),
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required', 'max:255']),
            ImportColumn::make('type')
                ->rules(['max:255']),
            ImportColumn::make('registered')
                ->rules(['nullable', 'date']),
            ImportColumn::make('terminated')
                ->rules(['nullable', 'date']),
            ImportColumn::make('closed')
                ->requiredMapping()
                ->boolean()
                ->rules(['required', 'boolean']),
            ImportColumn::make('address')
                ->rules(['max:255']),
            ImportColumn::make('region')
                ->rules(['max:255']),
            ImportColumn::make('city')
                ->rules(['max:255']),
            ImportColumn::make('index')
                ->rules(['max:255']),
            // category import removed
        ];
    }

    public function resolveRecord(): ?Company
    {
        // Match existing records by `regcode` to prevent duplicate creation when re-importing the same CSV.
        if (filled($this->data['regcode'] ?? null)) {
            return Company::firstOrNew([
                'regcode' => $this->data['regcode'],
            ]);
        }

        return new Company();
    }

    /**
     * Run import jobs synchronously when the IMPORTS_SYNC env var is truthy.
     * Set IMPORTS_SYNC=true in your `.env` for immediate processing (dev only).
     */
    public function getJobConnection(): ?string
    {
        return env('IMPORTS_SYNC', false) ? 'sync' : null;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your company import has completed and ' . number_format($import->successful_rows) . ' ' . str('row')->plural($import->successful_rows) . ' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to import.';
        }

        return $body;
    }
}
