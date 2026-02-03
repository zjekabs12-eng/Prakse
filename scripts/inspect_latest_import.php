<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Filament\Actions\Imports\Models\Import as FilamentImport;
use Filament\Actions\Imports\Models\FailedImportRow;
use App\Models\Company;

$import = FilamentImport::latest()->first();
if (! $import) {
    echo "No imports found.\n";
    exit;
}

echo "Latest import:\n";
echo "ID: {$import->id}\n";
echo "File: {$import->file_name}\n";
echo "File path: {$import->file_path}\n";
echo "Importer: {$import->importer}\n";
echo "Total rows: {$import->total_rows}\n";
echo "Processed rows: {$import->processed_rows}\n";
echo "Successful rows: {$import->successful_rows}\n";
echo "Completed at: {$import->completed_at}\n";
echo "User ID: {$import->user_id}\n\n";

$failed = FailedImportRow::where('import_id', $import->id)->get();
if ($failed->isEmpty()) {
    echo "No failed rows recorded for this import.\n\n";
} else {
    echo "Failed rows (count: {$failed->count()}):\n";
    foreach ($failed as $r) {
        echo "- id: {$r->id}\n";
        echo "  validation_error: {$r->validation_error}\n";
        echo "  data: " . json_encode($r->data) . "\n\n";
    }
}

echo "Companies count: " . Company::count() . "\n";
echo "Sample companies:\n";
print_r(Company::latest()->take(10)->get()->toArray());
