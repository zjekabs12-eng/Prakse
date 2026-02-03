<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Registers a console command to process pending imports synchronously.
        // Usage: php artisan imports:process-pending
        \Illuminate\Support\Facades\Artisan::command('imports:process-pending', function () {
            $this->comment('Processing pending imports...');

            $imports = \Filament\Actions\Imports\Models\Import::query()
                ->whereNull('completed_at')
                ->orWhereColumn('processed_rows', '<', 'total_rows')
                ->get();

            if ($imports->isEmpty()) {
                $this->comment('No pending imports found.');

                return 0;
            }

            foreach ($imports as $import) {
                $this->comment("Import #{$import->id} — file: {$import->file_name}");

                $filePath = $import->file_path;

                if (! file_exists($filePath)) {
                    $this->error("File not found: {$filePath}");

                    continue;
                }

                try {
                    $reader = \League\Csv\Reader::createFromPath($filePath, 'r');
                } catch (\Throwable $e) {
                    $this->error('Failed to open CSV: ' . $e->getMessage());

                    continue;
                }

                // Guess delimiter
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

                $importerClass = $import->importer;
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

                $chunkIterator = new \Filament\Support\ChunkIterator($results->getRecords(), chunkSize: 100);
                $importChunks = $chunkIterator->get();

                foreach ($importChunks as $chunk) {
                    $job = app(\Filament\Actions\Imports\Jobs\ImportCsv::class, [
                        'import' => $import,
                        'rows' => base64_encode(serialize($chunk)),
                        'columnMap' => $columnMap,
                        'options' => [],
                    ]);

                    // Run synchronously so this command completes the imports immediately.
                    \Illuminate\Support\Facades\Bus::dispatchSync($job);

                    $this->info("Processed a chunk (" . count($chunk) . " rows)");
                }

                $import->refresh();

                if ($import->processed_rows >= $import->total_rows) {
                    $import->touch('completed_at');

                    event(new \Filament\Actions\Imports\Events\ImportCompleted($import, $columnMap, []));

                    $this->info("Import #{$import->id} completed. Successful rows: {$import->successful_rows}");
                } else {
                    $this->warn("Import #{$import->id} processed {$import->processed_rows} of {$import->total_rows} rows.");
                }
            }

            return 0;
        });
    }
}
