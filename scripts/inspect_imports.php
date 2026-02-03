<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Filament\Actions\Imports\Models\Import as FilamentImport;
use Filament\Actions\Imports\Models\FailedImportRow;
use App\Models\Company;

$ids = [3,4,5];
$imports = FilamentImport::whereIn('id', $ids)->get();
echo "IMPORTS:\n";
foreach ($imports as $import) {
    echo "#{$import->id} file: {$import->file_name}\n";
    echo " total: {$import->total_rows}, processed: {$import->processed_rows}, successful: {$import->successful_rows}, completed_at: {$import->completed_at}\n";
}

echo "\nFAILED ROWS:\n";
$rows = FailedImportRow::whereIn('import_id', $ids)->get();
foreach ($rows as $row) {
    echo "id: {$row->id} import_id: {$row->import_id} validation_error: {$row->validation_error}\n";
    echo "data: " . json_encode($row->data) . "\n\n";
}

echo "COMPANIES COUNT: " . Company::count() . "\n";
echo "COMPANIES SAMPLE:\n";
$companies = Company::latest()->take(10)->get()->toArray();
print_r($companies);
