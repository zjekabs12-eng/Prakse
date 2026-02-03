<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Filament\Actions\Imports\Models\Import as FilamentImport;
use Filament\Actions\Imports\Jobs\ImportCsv;
use Filament\Support\ChunkIterator;
use League\Csv\Reader as CsvReader;

$importId = $argv[1] ?? null;
if (! $importId) {
    echo "Usage: php recreate_import_from_existing.php <import_id>\n";
    exit(1);
}

$existing = FilamentImport::find($importId);
if (! $existing) {
    echo "Import {$importId} not found\n";
    exit(1);
}

$filePath = $existing->file_path;
if (! file_exists($filePath)) {
    echo "File does not exist: {$filePath}\n";
    exit(1);
}

$reader = CsvReader::createFromPath($filePath, 'r');

// try to detect delimiter
$delimiterCounts = \League\Csv\Info::getDelimiterStats($reader, delimiters: [',', ';', '|', "\t"], limit: 10);
$delimiter = array_search(max($delimiterCounts), $delimiterCounts);
if (filled($delimiter)) {
    $reader->setDelimiter($delimiter);
}

$reader->setHeaderOffset(0);
$results = (new \League\Csv\Statement())->process($reader);

// Build column map from importer guesses and CSV headers
$csvColumns = $reader->getHeader();
$lowercaseCsvColumnValues = array_map(fn($v) => mb_strtolower($v), $csvColumns);
$lowercaseCsvColumnKeys = array_combine($lowercaseCsvColumnValues, $csvColumns);

$importerClass = $existing->importer;
$columns = $importerClass::getColumns();

$columnMap = array_reduce($columns, function (array $carry, $column) use ($lowercaseCsvColumnKeys, $lowercaseCsvColumnValues) {
    $columnName = $column->getName();

    $intersection = array_intersect(
        $lowercaseCsvColumnValues,
        $column->getGuesses(),
    );

    $first = \Illuminate\Support\Arr::first($intersection);

    $carry[$columnName] = $first ? ($lowercaseCsvColumnKeys[$first] ?? null) : null;

    return $carry;
}, []);

// create new import record
$new = app(FilamentImport::class);
$new->user()->associate($existing->user);
$new->file_name = basename($filePath);
$new->file_path = $filePath;
$new->importer = $existing->importer;
$new->total_rows = $results->count();
$new->save();

$chunkIterator = new ChunkIterator($results->getRecords(), chunkSize: 100);
$chunks = $chunkIterator->get();
foreach ($chunks as $chunk) {
    $job = app(ImportCsv::class, [
        'import' => $new,
        'rows' => base64_encode(serialize($chunk)),
        'columnMap' => $columnMap,
        'options' => [],
    ]);

    \Illuminate\Support\Facades\Bus::dispatchSync($job);
    echo "Processed chunk (" . count($chunk) . " rows)\n";
}

$new->refresh();
echo "New Import #{$new->id} done: successful_rows = {$new->successful_rows}, processed_rows = {$new->processed_rows}\n";

$failed = $new->failedRows()->get();
if ($failed->isNotEmpty()) {
    echo "Failed rows:\n";
    foreach ($failed as $r) {
        echo "- id {$r->id} error: {$r->validation_error}\n";
    }
} else {
    echo "No failed rows.\n";
}
