<?php

namespace App\Http\Controllers;

use App\Jobs\ExportJob;
use App\Jobs\ImportJob;
use App\Models\CustomActivity;
use App\Models\ExportHistory;
use App\Models\Projects;
use App\Models\Tasks;
use App\Models\User;
use App\Services\ExcelImportValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TasksController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only([
            'search',
            'status',
            'priority',
            'assigned_to',
            'project_id',
            'trashed',
            'sortBy',
            'sortOrder',
        ]);
        $filters['trashed'] = filter_var($filters['trashed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $tasks = Tasks::query()
            ->select(['id', 'title', 'description', 'project_id', 'created_by', 'assigned_to', 'status', 'priority', 'due_date', 'created_at', 'deleted_at'])
            ->with([
                'project' => fn ($q) => $q->withTrashed()->select(['id', 'name']),
                'assigned:id,name',
            ])
            ->filter($filters)
            ->paginate(10)
            ->withQueryString();

        return inertia('Tasks', [
            'tasks' => $tasks,
            'filters' => $filters,
            'file' => fn () => ExportHistory::where('user_id', auth()->id())
                ->where('type', 'tasks')
                ->where('status', 'completed')
                ->latest()
                ->first(['id', 'file_path', 'created_at']),
            'tim' => fn () => User::where('is_active', true)
                ->select(['id', 'name'])
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['tim', 'manager', 'admin']))
                ->orderBy('name')
                ->get(),
            'projects' => fn () => Projects::select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'project_id' => ['required', 'exists:projects,id'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'priority' => ['required', 'in:low,medium,high'],
            'due_date' => ['required', 'date'],
        ]);

        Tasks::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'created_by' => auth()->id(),
            'assigned_to' => $validated['assigned_to'] ?? null,
            'project_id' => $validated['project_id'],
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'],
        ]);

        return redirect()->route('tasks')->with('success', 'Task created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): Response
    {
        $task = Tasks::with([
            'assigned' => fn ($q) => $q->withTrashed()->select(['id', 'name']),
            'project' => fn ($q) => $q->withTrashed()->select(['id', 'name']),
            'creator' => fn ($q) => $q->withTrashed()->select(['id', 'name']),
        ])->findOrFail($id);

        $activities = CustomActivity::forSubject($task)
            ->with('causer:id,name')
            ->latest()
            ->limit(50)
            ->get()
            ->reverse()
            ->values()
            ->map(function ($activity) {
                $props = $activity->properties->toArray();

                return [
                    'event' => ucfirst((string) $activity->event),
                    'user' => $activity->causer?->name ?? 'System',
                    'date' => $activity->created_at->toDayDateTimeString(),
                    'description' => $activity->description,
                    'changes' => [
                        'old' => $props['old'] ?? null,
                        'attributes' => $props['attributes'] ?? null,
                    ],
                ];
            });

        return Inertia::render('Task/Show', [
            'task' => $task,
            'auditTrail' => $activities,
        ]);
    }

    public function auditTrail(Request $request): Response
    {
        $activities = CustomActivity::with(['causer:id,name', 'subject'])
            ->where(function ($query) {
                $query->where('subject_type', Tasks::class)
                    ->orWhere('log_name', 'Task');
            })
            ->latest()
            ->paginate(10)
            ->through(function ($activity) {
                return [
                    'event' => ucfirst(str_replace('_', ' ', (string) $activity->description)),
                    'user' => optional($activity->causer)->name ?? 'System',
                    'description' => $activity->properties['note']
                        ?? optional($activity->subject)->title
                        ?? '-',
                    'date' => $activity->created_at->format('Y-m-d H:i:s'),
                ];
            })
            ->withQueryString();

        return Inertia::render('Task/History', [
            'auditTrail' => $activities,
        ]);
    }

    public function uploadAttachment(Request $request, string $taskId): RedirectResponse
    {
        $request->validate([
            'attachment' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $task = Tasks::findOrFail($taskId);
        $file = $request->file('attachment');
        $path = $file->store('task/attachments', 'local');
        $currentAttachments = $task->attachments;

        if (! is_array($currentAttachments)) {
            $currentAttachments = is_string($currentAttachments)
                ? json_decode($currentAttachments, true) ?? []
                : [];
        }

        $index = count($currentAttachments);
        $currentAttachments[] = [
            'path' => $path,
            'url' => route('task.download-attachment', [$task->id, $index]),
            'uploaded_at' => now()->toDateTimeString(),
            'original_name' => $file->getClientOriginalName(),
        ];

        $task->update([
            'attachments' => $currentAttachments,
        ]);

        return redirect()->route('tasks.show', $task->id)->with('success', 'Attachment uploaded successfully.');
    }

    public function downloadAttachment(string $taskId, int $index)
    {
        $task = Tasks::findOrFail($taskId);
        $attachments = is_array($task->attachments) ? $task->attachments : [];

        if (! isset($attachments[$index]['path'])) {
            abort(404, 'Attachment not found.');
        }

        $attachment = $attachments[$index];
        $path = $attachment['path'];
        $disk = Storage::disk('local')->exists($path)
            ? 'local'
            : (Storage::disk('public')->exists($path) ? 'public' : null);

        if (! $disk) {
            abort(404, 'Attachment file not found.');
        }

        return Storage::disk($disk)->response($path, $attachment['original_name'] ?? basename($path));
    }

    public function deleteAttachment(string $taskId, int $index): RedirectResponse
    {
        $task = Tasks::findOrFail($taskId);
        $attachments = is_array($task->attachments) ? array_values($task->attachments) : [];

        if (! isset($attachments[$index])) {
            return redirect()->route('tasks.show', $task->id)->with('error', 'Attachment not found.');
        }

        $path = $attachments[$index]['path'] ?? null;
        if ($path) {
            Storage::disk('local')->delete($path);
            Storage::disk('public')->delete($path);
        }

        array_splice($attachments, $index, 1);

        $reindexed = collect($attachments)->values()->map(function ($item, $newIndex) use ($task) {
            $item['url'] = route('task.download-attachment', [$task->id, $newIndex]);

            return $item;
        })->all();

        $task->update([
            'attachments' => $reindexed,
        ]);

        return redirect()->route('tasks.show', $task->id)->with('success', 'Attachment deleted successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'project_id' => ['required', 'exists:projects,id'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'priority' => ['required', 'in:low,medium,high'],
            'due_date' => ['required', 'date'],
        ]);

        $task = Tasks::findOrFail($id);
        $task->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'assigned_to' => $validated['assigned_to'] ?? null,
            'project_id' => $validated['project_id'],
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'],
        ]);

        return redirect()->route('tasks')->with('success', 'Task updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $task = Tasks::withTrashed()->findOrFail($id);

        if ($task->trashed()) {
            return redirect()->route('tasks')->with('error', 'Task already deleted.');
        }

        $task->delete();

        return redirect()->route('tasks')->with('success', 'Task deleted successfully.');
    }

    public function restore(string $id): RedirectResponse
    {
        $task = Tasks::onlyTrashed()->findOrFail($id);
        $task->restore();

        return redirect()->route('tasks')->with('success', 'Task restored successfully.');
    }

    public function export(Request $request): RedirectResponse
    {
        $allowedFields = ['title', 'description', 'created_by', 'project_id', 'assigned_to', 'status', 'priority', 'due_date', 'created_at', 'updated_at'];

        $validated = $request->validate([
            'fields' => ['sometimes', 'array', 'min:1'],
            'fields.*' => ['string', Rule::in($allowedFields)],
        ]);

        $fields = $validated['fields'] ?? $allowedFields;
        $filename = 'tasks_'.now()->format('Ymd_His').'_'.Str::random(5).'.xlsx';
        $filePath = "exports/{$filename}";

        $history = ExportHistory::create([
            'user_id' => auth()->id(),
            'type' => 'tasks',
            'file_path' => $filePath,
            'status' => 'pending',
        ]);

        try {
            ExportJob::dispatchSync(Tasks::class, $fields, $filePath, $history->id);
        } catch (Throwable $e) {
            return back()->with('error', 'Failed to export tasks. Please try again.');
        }

        activity('Task')
            ->causedBy(auth()->user())
            ->withProperties([
                'note' => "Exported tasks ({$filename})",
                'fields' => $fields,
                'file_path' => $filePath,
            ])
            ->log('Exported Tasks');

        return back()->with('success', 'Tasks exported successfully. Click Download Export to save the file.');
    }

    public function importExcel(Request $request, ExcelImportValidator $validator): RedirectResponse
    {
        $file = $validator->validateUpload($request);

        $requiredFields = ['title', 'project_id', 'status'];
        $optionalFields = ['description', 'assigned_to', 'priority', 'due_date'];
        $fields = array_merge($requiredFields, $optionalFields);

        $sheet = $validator->readFirstSheet($file);
        $error = $validator->validateRows($sheet, $requiredFields, [
            'title' => ['required', 'string', 'max:255'],
            'project_id' => ['required', 'uuid', 'exists:projects,id'],
            'assigned_to' => ['nullable', 'uuid', 'exists:users,id'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
        ]);

        if ($error !== null) {
            return to_route('tasks')->with('error', $error);
        }

        $filePath = $file->store('imports', 'local');

        try {
            ImportJob::dispatchSync(Tasks::class, $fields, $filePath, [
                'created_by' => auth()->id(),
            ]);
        } catch (Throwable $e) {
            return to_route('tasks')->with('error', 'Failed to import tasks: '.$e->getMessage());
        }

        return to_route('tasks')->with('success', 'Tasks imported successfully.');
    }
}
