<?php

namespace App\Jobs;

use App\Exports\DynamicExport;
use App\Models\ExportHistory;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $modelClass,
        public array $fields,
        public string $path,
        public ?string $historyId = null,
    ) {}

    public function handle(): void
    {
        try {
            Excel::store(
                new DynamicExport($this->modelClass, $this->fields),
                $this->path,
                'local'
            );

            if ($this->historyId) {
                ExportHistory::where('id', $this->historyId)->update([
                    'status' => 'completed',
                    'error_message' => null,
                ]);
            }
        } catch (Throwable $e) {
            if ($this->historyId) {
                ExportHistory::where('id', $this->historyId)->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }

            throw $e;
        }
    }
}
