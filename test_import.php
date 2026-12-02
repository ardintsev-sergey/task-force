<?php

declare(strict_types=1);

use taskforce\converter\CsvSqlConverter;

require_once __DIR__ . '/vendor/autoload.php';

$datasets = [
    'cities' => ['name' => 'name', 'lat' => 'latitude', 'long' => 'longitude'],
    'categories' => ['name' => 'name', 'icon' => 'icon'],
];

$converter = new CsvSqlConverter();
foreach ($datasets as $table => $columns) {
    $count = $converter->convert(
        __DIR__ . "/data/csv/$table.csv",
        __DIR__ . "/data/sql/$table.sql",
        $table,
        $columns
    );
    echo "$table.sql — $count записей" . PHP_EOL;
}
