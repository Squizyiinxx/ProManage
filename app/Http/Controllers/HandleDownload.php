<?php

namespace App\Http\Controllers;

use App\Models\ExportHistory;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HandleDownload extends Controller
{
    public function downloadExport(string $id)
    {
        $file = ExportHistory::find($id);

        if (! $file || $file->user_id !== auth()->id() || ! Storage::disk('local')->exists($file->file_path)) {
            abort(404, 'Export file not found.');
        }

        return Storage::disk('local')->download($file->file_path);
    }

    public function downloadImportTemplate(string $type): StreamedResponse
    {
        $templates = [
            'clients' => [
                'headers' => ['name', 'email', 'phone', 'company', 'address', 'is_active'],
                'sample' => ['Budi Santoso', 'budi@example.com', '+628123456789', 'PT Contoh Sejahtera', 'Jl. Sudirman No. 1, Jakarta', '1'],
            ],
            'projects' => [
                'headers' => ['name', 'client_id', 'manager_id', 'status', 'started_at', 'deadline', 'description'],
                'sample' => ['Website Redesign', '00000000-0000-0000-0000-000000000001', '00000000-0000-0000-0000-000000000002', 'planned', '2026-01-15', '2026-03-30', 'Sample project description'],
            ],
            'tasks' => [
                'headers' => ['title', 'project_id', 'status', 'description', 'assigned_to', 'priority', 'due_date'],
                'sample' => ['Setup repository', '00000000-0000-0000-0000-000000000001', 'pending', 'Sample task description', '00000000-0000-0000-0000-000000000002', 'medium', '2026-01-20 17:00:00'],
            ],
            'users' => [
                'headers' => ['name', 'email', 'password', 'is_active'],
                'sample' => ['Siti Rahma', 'siti@example.com', 'ChangeMe123!', '1'],
            ],
        ];

        abort_unless(isset($templates[$type]), 404, 'Import template not found.');

        $template = $templates[$type];

        return response()->streamDownload(function () use ($template) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, $template['headers'], ',', '"', '');
            fputcsv($handle, $template['sample'], ',', '"', '');
            fclose($handle);
        }, "{$type}-import-template.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
