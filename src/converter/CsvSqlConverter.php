<?php

declare(strict_types=1);

namespace taskforce\converter;

use SplFileObject;
use taskforce\exceptions\ConverterException;

final class CsvSqlConverter
{
    /**
     * @param array<string, string> $columns Соответствие заголовков CSV столбцам таблицы
     * @return int Количество записей в дампе
     */
    public function convert(string $csvPath, string $sqlPath, string $table, array $columns): int
    {
        $tableName = $this->quoteIdentifier($table);
        $columnNames = array_map($this->quoteIdentifier(...), array_values($columns));
        $csv = new SplFileObject($csvPath);
        $csv->setCsvControl(',', '"', '');
        if ($csv->fread(3) !== "\xEF\xBB\xBF") {
            $csv->rewind();
        }

        $header = $csv->fgetcsv();
        if ($header === false || $header === [null]) {
            throw new ConverterException("В файле $csvPath отсутствует заголовок CSV");
        }

        $sourceColumns = array_keys($columns);
        if (count($header) !== count($sourceColumns) || array_diff($sourceColumns, $header) !== []) {
            throw new ConverterException("Неожиданные столбцы CSV в файле $csvPath");
        }

        $values = [];
        $fieldPositions = array_flip($header);
        $recordNumber = 1;
        while (!$csv->eof()) {
            $recordNumber++;
            $row = $csv->fgetcsv();
            if ($row === false || $row === [null]) {
                continue;
            }

            if (count($row) !== count($header) || preg_match('//u', implode(',', $row)) !== 1) {
                throw new ConverterException("Некорректная запись № $recordNumber в файле $csvPath");
            }

            $fields = [];
            foreach ($sourceColumns as $field) {
                $fields[] = $this->quoteValue($row[$fieldPositions[$field]]);
            }

            $values[] = '(' . implode(', ', $fields) . ')';
        }

        $sql = "SET NAMES utf8mb4;\n";
        if ($values !== []) {
            $sql .= "\nINSERT INTO $tableName (" . implode(', ', $columnNames) . ") VALUES\n"
                . implode(",\n", $values) . ";\n";
        }

        $this->writeDump($sqlPath, $sql);

        return count($values);
    }

    private function quoteIdentifier(string $identifier): string
    {
        if (preg_match('/\A[a-zA-Z_][a-zA-Z_0-9]{0,63}\z/', $identifier) !== 1) {
            throw new ConverterException("Некорректное имя таблицы или столбца: $identifier");
        }

        return "`$identifier`";
    }

    private function quoteValue(string $value): string
    {
        // Шестнадцатеричные литералы сохраняют обратные слеши при любом режиме экранирования MySQL.
        if (str_contains($value, "\\") || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return "_utf8mb4 X'" . bin2hex($value) . "'";
        }

        return "'" . str_replace("'", "''", $value) . "'";
    }

    private function writeDump(string $path, string $sql): void
    {
        $temporaryPath = tempnam(dirname($path), '.fixtures-');
        if ($temporaryPath === false) {
            throw new ConverterException("Не удалось создать временный файл для дампа $path");
        }

        try {
            if (file_put_contents($temporaryPath, $sql) !== strlen($sql)
                || !chmod($temporaryPath, 0644)
                || !rename($temporaryPath, $path)
            ) {
                throw new ConverterException("Не удалось сохранить SQL-дамп $path");
            }
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }
}
