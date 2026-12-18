<?php

namespace App\Jobs;

use App\Imports\DynamicImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $modelClass,
        public array $fields,
        public string $path,
        public array $defaults = [],
    ) {}

    public function handle(): void
    {
        try {
            Excel::import(
                new DynamicImport($this->modelClass, $this->fields, $this->defaults),
                $this->path,
                'local'
            );
        } catch (Throwable $e) {
            Log::error("ImportJob failed: {$e->getMessage()}", [
                'model' => $this->modelClass,
                'path' => $this->path,
            ]);
            throw $e;
        } finally {
            Storage::disk('local')->delete($this->path);
        }
    }
}
