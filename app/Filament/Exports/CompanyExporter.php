<?php

namespace App\Filament\Exports;

use App\Models\Company;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class CompanyExporter extends Exporter
{
    protected static ?string $model = Company::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make(name:'id')->label('ID'),
            ExportColumn::make(name:'regcode')->label('Regcode'),
            ExportColumn::make(name:'name')->label('Name'),
            ExportColumn::make(name:'type')->label('Type'),
            ExportColumn::make(name:'registered')->label('Registered'),
            ExportColumn::make(name:'terminated')->label('Terminated'),
            ExportColumn::make(name:'closed')->label('Closed'),
            ExportColumn::make(name:'address')->label('Address'),
            ExportColumn::make(name:'region')->label('Region'),
            ExportColumn::make(name:'city')->label('City'),
            ExportColumn::make(name:'index')->label('Index')
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your company export has completed and ' . number_format($export->successful_rows) . ' ' . str('row')->plural($export->successful_rows) . ' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}
