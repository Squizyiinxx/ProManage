<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

class ExcelImportValidator
{
    private const LOOKUP_CHUNK_SIZE = 500;

    public function validateUpload(Request $request): UploadedFile
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'extensions:xlsx,xls,csv', 'max:10240'],
        ]);

        return $request->file('file');
    }

    public function readFirstSheet(UploadedFile $file): Collection
    {
        $reader = new class implements ToCollection, WithHeadingRow
        {
            public function collection(Collection $rows): void {}
        };

        $sheets = Excel::toCollection($reader, $file);
        $sheet = $sheets->first() ?? collect();

        return $sheet->filter(function ($row) {
            if (! $row instanceof Collection) {
                return false;
            }

            return $row->filter(fn ($value) => $value !== null && trim((string) $value) !== '')->isNotEmpty();
        })->values();
    }

    public function validateRows(Collection $sheet, array $requiredFields, array $rowRules = [], string $uniqueColumn = ''): ?string
    {
        if ($sheet->isEmpty()) {
            return 'The uploaded file is empty or contains no data rows.';
        }

        [$scalarRules, $batchedChecks] = $this->partitionDatabaseRules($rowRules);

        $seenValues = [];
        $normalizedRows = [];
        $candidateValues = [];

        // Pass 1: required columns, in-file duplicates, and scalar validation (0 DB queries).
        foreach ($sheet as $index => $row) {
            $excelRow = $index + 2;

            foreach ($requiredFields as $field) {
                if (! $row->has($field) || $row[$field] === null || trim((string) $row[$field]) === '') {
                    return "Missing required value in column '{$field}' at row {$excelRow}.";
                }
            }

            if ($uniqueColumn !== '' && $row->has($uniqueColumn)) {
                $candidate = strtolower(trim((string) $row[$uniqueColumn]));
                if (isset($seenValues[$candidate])) {
                    return "Duplicate value '{$row[$uniqueColumn]}' in column '{$uniqueColumn}' at row {$excelRow}.";
                }
                $seenValues[$candidate] = true;
            }

            $rowData = $row->map(fn ($value) => is_string($value) ? trim($value) : $value)->toArray();

            if (! empty($scalarRules)) {
                $validator = Validator::make($rowData, $scalarRules);
                if ($validator->fails()) {
                    return "Row {$excelRow}: {$validator->errors()->first()}";
                }
            }

            foreach ($batchedChecks as $check) {
                $value = $rowData[$check['field']] ?? null;
                if ($value !== null && $value !== '') {
                    $stringValue = (string) $value;
                    $candidateValues[$check['cacheKey']][$stringValue] = $stringValue;
                }
            }

            $normalizedRows[$excelRow] = $rowData;
        }

        if (empty($batchedChecks) || empty($candidateValues)) {
            return null;
        }

        // Pass 2: batch database existence/uniqueness checks in chunks instead of 1 query per row.
        $existingSets = [];
        foreach ($batchedChecks as $check) {
            $cacheKey = $check['cacheKey'];
            if (isset($existingSets[$cacheKey]) || empty($candidateValues[$cacheKey])) {
                continue;
            }

            $found = [];
            foreach (array_chunk(array_values($candidateValues[$cacheKey]), self::LOOKUP_CHUNK_SIZE) as $chunk) {
                $matches = DB::table($check['table'])
                    ->whereIn($check['column'], $chunk)
                    ->pluck($check['column']);

                foreach ($matches as $match) {
                    $found[(string) $match] = true;
                }
            }

            $existingSets[$cacheKey] = $found;
        }

        foreach ($normalizedRows as $excelRow => $rowData) {
            foreach ($batchedChecks as $check) {
                $value = $rowData[$check['field']] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }

                $exists = isset($existingSets[$check['cacheKey']][(string) $value]);
                $label = str_replace('_', ' ', $check['field']);

                if ($check['type'] === 'exists' && ! $exists) {
                    return "Row {$excelRow}: The selected {$label} is invalid.";
                }

                if ($check['type'] === 'unique' && $exists) {
                    return "Row {$excelRow}: The {$label} has already been taken.";
                }
            }
        }

        return null;
    }

    /**
     * Separate simple exists/unique string rules so they can be verified via batched WHERE IN queries.
     *
     * @return array{0: array<string, mixed>, 1: array<int, array{field: string, type: string, table: string, column: string, cacheKey: string}>}
     */
    private function partitionDatabaseRules(array $rowRules): array
    {
        $scalarRules = [];
        $batchedChecks = [];

        foreach ($rowRules as $field => $rules) {
            $ruleList = is_string($rules) ? explode('|', $rules) : (array) $rules;
            $kept = [];

            foreach ($ruleList as $rule) {
                if (is_string($rule) && preg_match('/^(exists|unique):([a-zA-Z0-9_]+)(?:,([a-zA-Z0-9_]+))?$/', $rule, $matches) === 1) {
                    $type = $matches[1];
                    $table = $matches[2];
                    $column = $matches[3] ?? $field;
                    $batchedChecks[] = [
                        'field' => $field,
                        'type' => $type,
                        'table' => $table,
                        'column' => $column,
                        'cacheKey' => "{$table}.{$column}",
                    ];

                    continue;
                }

                $kept[] = $rule;
            }

            if (! empty($kept)) {
                $scalarRules[$field] = $kept;
            }
        }

        return [$scalarRules, $batchedChecks];
    }
}
