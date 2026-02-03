<?php

use Illuminate\Support\Facades\Route;
use App\Models\Company;
use Illuminate\Http\Request;

Route::get('/filament/exports/companies', function (Request $request) {
    $companies = Company::query()->get();

    $filename = 'companies-' . now()->format('Ymd-His') . '.csv';

    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];

    $callback = function () use ($companies) {
        $handle = fopen('php://output', 'w');
        fputcsv($handle, ['ID', 'Regcode', 'Name', 'Type', 'Registered', 'Terminated', 'Closed', 'Address', 'Region', 'City', 'Index']);

        foreach ($companies as $c) {
            fputcsv($handle, [
                $c->id,
                $c->regcode,
                $c->name,
                $c->type,
                optional($c->registered)->toDateString(),
                optional($c->terminated)->toDateString(),
                $c->closed ? '1' : '0',
                $c->address,
                $c->region,
                $c->city,
                $c->index,
                // category removed
            ]);
        }

        fclose($handle);
    };

    return response()->stream($callback, 200, $headers);
})->name('filament.exports.companies');


Route::get('/', function () {
    return view('welcome');
});
