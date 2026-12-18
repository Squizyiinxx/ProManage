<?php

namespace App\Exports;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class DynamicExport implements FromQuery, WithCustomChunkSize, WithHeadings, WithMapping
{
    use Exportable;

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<int, string>  $fields
     */
    public function __construct(
        protected string $modelClass,
        protected array $fields,
    ) {}

    public function query(): Builder
    {
        /** @var Model $model */
        $model = new $this->modelClass;

        return $this->modelClass::query()
            ->select($this->fields)
            ->orderBy($model->getQualifiedKeyName());
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    public function headings(): array
    {
        return $this->fields;
    }

    public function map($row): array
    {
        $mapped = [];

        foreach ($this->fields as $field) {
            $value = $row->{$field};

            if ($value instanceof DateTimeInterface) {
                $mapped[] = $value->format('Y-m-d H:i:s');

                continue;
            }

            if (is_bool($value)) {
                $mapped[] = $value ? 'Yes' : 'No';

                continue;
            }

            if (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) {
                $mapped[] = "'".$value;

                continue;
            }

            $mapped[] = $value;
        }

        return $mapped;
    }
}
