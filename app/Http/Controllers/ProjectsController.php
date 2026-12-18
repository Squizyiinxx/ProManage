<?php

namespace App\Http\Controllers;

use App\Jobs\ExportJob;
use App\Jobs\ImportJob;
use App\Models\Client;
use App\Models\CustomActivity;
use App\Models\ExportHistory;
use App\Models\Projects;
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

class ProjectsController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Projects::query()
            ->select(['id', 'name', 'description', 'client_id', 'manager_id', 'status', 'started_at', 'deadline', 'created_at', 'deleted_at'])
            ->with(['client:id,name', 'manager:id,name'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->input('search').'%';

                return $query->where(function ($q) use ($search) {
                    $q->whereLike('name', $search)
                        ->orWhereLike('description', $search);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                return $query->where('status', $request->input('status'));
            })
            ->when($request->filled('client_id'), function ($query) use ($request) {
                return $query->where('client_id', $request->input('client_id'));
            })
            ->when($request->filled('manager_id'), function ($query) use ($request) {
                return $query->where('manager_id', $request->input('manager_id'));
            })
            ->when($request->boolean('trashed'), function ($query) {
                return $query->onlyTrashed();
            });

        $allowedSortFields = ['name', 'status', 'created_at', 'started_at', 'deadline'];
        $sortBy = in_array($request->input('sortBy'), $allowedSortFields, true)
            ? $request->input('sortBy')
            : 'name';

        $sortOrderInput = strtolower((string) $request->input('sortOrder', 'asc'));
        $sortOrder = in_array($sortOrderInput, ['asc', 'desc'], true)
            ? $sortOrderInput
            : 'asc';

        $projects = $query->orderBy($sortBy, $sortOrder)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Projects', [
            'projects' => $projects,
            'clients' => fn () => Client::select(['id', 'name', 'company'])
                ->orderBy('name')
                ->get(),
            'managers' => fn () => User::select(['id', 'name'])
                ->where('is_active', true)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['manager', 'admin']))
                ->orderBy('name')
                ->get(),
            'file' => fn () => ExportHistory::where('user_id', auth()->id())
                ->where('type', 'projects')
                ->where('status', 'completed')
                ->latest()
                ->first(['id', 'file_path', 'created_at']),
            'filters' => $request->only(['search', 'status', 'client_id', 'manager_id', 'sortBy', 'sortOrder', 'trashed']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'client_id' => ['required', 'uuid', 'exists:clients,id'],
            'manager_id' => ['required', 'uuid', 'exists:users,id'],
            'status' => ['sometimes', 'in:planned,in_progress,completed'],
            'started_at' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:started_at'],
        ]);

        Projects::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'client_id' => $validated['client_id'],
            'manager_id' => $validated['manager_id'],
            'status' => $validated['status'] ?? 'planned',
            'started_at' => $validated['started_at'],
            'deadline' => $validated['deadline'] ?? null,
        ]);

        return redirect()->route('projects')->with('success', 'Project created successfully.');
    }

    public function uploadAttachments(Request $request, string $projectId): RedirectResponse
    {
        $request->validate([
            'attachment' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $project = Projects::findOrFail($projectId);
        $file = $request->file('attachment');
        $path = $file->store('project/attachments', 'local');
        $currentAttachments = $project->attachments;

        if (! is_array($currentAttachments)) {
            $currentAttachments = is_string($currentAttachments)
                ? json_decode($currentAttachments, true) ?? []
                : [];
        }

        $index = count($currentAttachments);
        $currentAttachments[] = [
            'path' => $path,
            'url' => route('projects.download-attachment', [$project->id, $index]),
            'uploaded_at' => now()->toDateTimeString(),
            'original_name' => $file->getClientOriginalName(),
        ];

        $project->update([
            'attachments' => $currentAttachments,
        ]);

        return redirect()->route('projects.show', $project->id)->with('success', 'Attachment uploaded successfully.');
    }

    public function downloadAttachment(string $projectId, int $index)
    {
        $project = Projects::findOrFail($projectId);
        $attachments = is_array($project->attachments) ? $project->attachments : [];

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

    public function deleteAttachment(string $projectId, int $index): RedirectResponse
    {
        $project = Projects::findOrFail($projectId);
        $attachments = is_array($project->attachments) ? array_values($project->attachments) : [];

        if (! isset($attachments[$index])) {
            return redirect()->route('projects.show', $project->id)->with('error', 'Attachment not found.');
        }

        $path = $attachments[$index]['path'] ?? null;
        if ($path) {
            Storage::disk('local')->delete($path);
            Storage::disk('public')->delete($path);
        }

        array_splice($attachments, $index, 1);

        $reindexed = collect($attachments)->values()->map(function ($item, $newIndex) use ($project) {
            $item['url'] = route('projects.download-attachment', [$project->id, $newIndex]);

            return $item;
        })->all();

        $project->update([
            'attachments' => $reindexed,
        ]);

        return redirect()->route('projects.show', $project->id)->with('success', 'Attachment deleted successfully.');
    }

    public function show(string $id): Response
    {
        $project = Projects::with([
            'client' => fn ($q) => $q->withTrashed()->select(['id', 'name']),
            'manager' => fn ($q) => $q->withTrashed()->select(['id', 'name']),
            'tasks' => function ($query) {
                $query->select(['id', 'project_id', 'title', 'status', 'priority', 'created_at'])
                    ->latest()
                    ->limit(3);
            },
        ])->findOrFail($id);

        $createdActivity = CustomActivity::forSubject($project)
            ->where('event', 'created')
            ->with('causer:id,name')
            ->oldest()
            ->first();

        $updatedActivity = CustomActivity::forSubject($project)
            ->where('event', 'updated')
            ->with('causer:id,name')
            ->latest()
            ->first();

        return Inertia::render('Projects/Show', [
            'project' => $project,
            'auditTrail' => [
                'createdBy' => $createdActivity?->causer?->name,
                'createdAt' => $createdActivity?->created_at?->toDateTimeString(),
                'updatedBy' => $updatedActivity?->causer?->name,
                'updatedAt' => $updatedActivity?->created_at?->toDateTimeString(),
            ],
        ]);
    }

    public function auditTrail(Request $request): Response
    {
        $activities = CustomActivity::with(['causer:id,name', 'subject'])
            ->where(function ($query) {
                $query->where('subject_type', Projects::class)
                    ->orWhere('log_name', 'Project');
            })
            ->latest()
            ->paginate(10)
            ->through(function ($activity) {
                return [
                    'event' => ucfirst(str_replace('_', ' ', (string) $activity->description)),
                    'user' => optional($activity->causer)->name ?? 'System',
                    'description' => $activity->properties['note']
                        ?? optional($activity->subject)->name
                        ?? '-',
                    'date' => $activity->created_at->format('Y-m-d H:i:s'),
                ];
            })
            ->withQueryString();

        return Inertia::render('Projects/History', [
            'auditTrail' => $activities,
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'client_id' => ['required', 'uuid', 'exists:clients,id'],
            'manager_id' => ['required', 'uuid', 'exists:users,id'],
            'status' => ['sometimes', 'in:planned,in_progress,completed'],
            'started_at' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:started_at'],
        ]);

        $project = Projects::findOrFail($id);
        $project->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'client_id' => $validated['client_id'],
            'manager_id' => $validated['manager_id'],
            'status' => $validated['status'] ?? $project->status,
            'started_at' => $validated['started_at'],
            'deadline' => $validated['deadline'] ?? null,
        ]);

        return redirect()->route('projects')->with('success', 'Project updated successfully.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $project = Projects::withTrashed()->findOrFail($id);

        if ($project->trashed()) {
            return redirect()->route('projects')->with('error', 'Project already deleted.');
        }

        $project->delete();

        return redirect()->route('projects')->with('success', 'Project deleted successfully.');
    }

    public function restore(string $id): RedirectResponse
    {
        $project = Projects::onlyTrashed()->findOrFail($id);
        $project->restore();

        return redirect()->route('projects')->with('success', 'Project restored successfully.');
    }

    public function export(Request $request): RedirectResponse
    {
        $allowedFields = ['name', 'description', 'client_id', 'manager_id', 'status', 'started_at', 'deadline', 'created_at', 'updated_at'];

        $validated = $request->validate([
            'fields' => ['sometimes', 'array', 'min:1'],
            'fields.*' => ['string', Rule::in($allowedFields)],
        ]);

        $fields = $validated['fields'] ?? $allowedFields;
        $filename = 'projects_'.now()->format('Ymd_His').'_'.Str::random(5).'.xlsx';
        $filePath = "exports/{$filename}";

        $history = ExportHistory::create([
            'user_id' => auth()->id(),
            'type' => 'projects',
            'file_path' => $filePath,
            'status' => 'pending',
        ]);

        try {
            ExportJob::dispatchSync(Projects::class, $fields, $filePath, $history->id);
        } catch (Throwable $e) {
            return back()->with('error', 'Failed to export projects. Please try again.');
        }

        activity('Project')
            ->causedBy(auth()->user())
            ->withProperties([
                'note' => "Exported projects ({$filename})",
                'fields' => $fields,
                'file_path' => $filePath,
            ])
            ->log('Exported Projects');

        return back()->with('success', 'Projects exported successfully. Click Download Export to save the file.');
    }

    public function markAscompleted(string $id): RedirectResponse
    {
        $project = Projects::findOrFail($id);
        $project->update(['status' => 'completed']);

        return redirect()->route('projects.show', $project->id)->with('success', 'Project marked as completed successfully.');
    }

    public function importExcel(Request $request, ExcelImportValidator $validator): RedirectResponse
    {
        $file = $validator->validateUpload($request);

        $requiredFields = ['name', 'client_id', 'manager_id', 'status'];
        $optionalFields = ['started_at', 'deadline', 'description'];
        $fields = array_merge($requiredFields, $optionalFields);

        $sheet = $validator->readFirstSheet($file);
        $error = $validator->validateRows($sheet, $requiredFields, [
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'uuid', 'exists:clients,id'],
            'manager_id' => ['required', 'uuid', 'exists:users,id'],
            'status' => ['required', Rule::in(['planned', 'in_progress', 'completed'])],
            'started_at' => ['nullable', 'date'],
            'deadline' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
        ]);

        if ($error !== null) {
            return to_route('projects')->with('error', $error);
        }

        $filePath = $file->store('imports', 'local');

        try {
            ImportJob::dispatchSync(Projects::class, $fields, $filePath);
        } catch (Throwable $e) {
            return to_route('projects')->with('error', 'Failed to import projects: '.$e->getMessage());
        }

        return to_route('projects')->with('success', 'Projects imported successfully.');
    }
}
