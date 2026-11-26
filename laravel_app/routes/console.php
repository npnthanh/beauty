<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('catalog:import', function () {
    $data = json_decode(file_get_contents(database_path('seed-data/catalog.json')), true, 512, JSON_THROW_ON_ERROR);
    foreach (array_keys($data) as $table) {
        if (Schema::hasTable($table)) {
            $this->error('Import stopped: '.$table.' already exists. Use a new empty database.');
            return 1;
        }
    }
    foreach (explode(';', file_get_contents(database_path('schema.sql'))) as $statement) {
        if (trim($statement) !== '') {
            DB::unprepared($statement);
        }
    }
    DB::transaction(function () use ($data) {
        foreach ($data as $table => $records) {
            foreach ($records as $record) {
                DB::table($table)->insert($record);
            }
        }
    });
    $this->info('Imported '.count($data['pages']).' pages and '.count($data['products']).' products.');
    return 0;
})->purpose('Import the saved catalog into a new empty MySQL/MariaDB database');
