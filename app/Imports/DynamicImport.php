<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DynamicImport implements ToCollection, WithHeadingRow
{
    protected string $modelClass;

    protected array $fields;

    protected array $defaults;

    public function __construct(string $modelClass, array $fields, array $defaults = [])
    {
        $this->modelClass = $modelClass;
        $this->fields = $fields;
        $this->defaults = $defaults;
    }

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                if ($this->isRowBlank($row)) {
                    continue;
                }

                $data = $this->defaults;

                foreach ($this->fields as $field) {
                    if (! $row->has($field)) {
                        continue;
                    }

                    $value = $row[$field];
                    if ($value === null || (is_string($value) && trim($value) === '')) {
                        continue;
                    }

                    if ($field === 'is_active') {
                        $value = $this->normalizeBoolean($value);
                    }

                    $data[$field] = is_string($value) ? trim($value) : $value;
                }

                $this->modelClass::create($data);
            }
        });
    }

    protected function isRowBlank(Collection $row): bool
    {
        foreach ($this->fields as $field) {
            $value = $row[$field] ?? null;
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    protected function normalizeBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'active'], true);
    }
}
