<?php

namespace App\Http\Controllers;

use App\Jobs\ExportJob;
use App\Jobs\ImportJob;
use App\Models\Client;
use App\Models\CustomActivity;
use App\Models\ExportHistory;
use App\Services\ExcelImportValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ClientController extends Controller
{
    /**
     * Display a listing of clients with filters and sorting.
     */
    public function index(Request $request): Response
    {
        $query = Client::query()
            ->select(['id', 'name', 'email', 'phone', 'company', 'address', 'is_active', 'created_at', 'deleted_at'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->input('search').'%';

                return $query->where(function ($q) use ($search) {
                    $q->whereLike('name', $search)
                        ->orWhereLike('company', $search)
                        ->orWhereLike('email', $search)
                        ->orWhereLike('phone', $search);
                });
            })
            ->when($request->boolean('trashed'), function ($query) {
                return $query->onlyTrashed();
            })
            ->when($request->filled('datePreset'), function ($query) use ($request) {
                switch ($request->input('datePreset')) {
                    case 'today':
                        $query->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()]);
                        break;
                    case 'month':
                        $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
                        break;
                    case 'year':
                        $query->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()]);
                        break;
                }
            });

        $allowedSortFields = ['name', 'company', 'created_at', 'is_active'];
        $sortBy = in_array($request->input('sortBy'), $allowedSortFields, true)
            ? $request->input('sortBy')
            : 'name';

        $sortOrderInput = strtolower((string) $request->input('sortOrder', 'asc'));
        $sortOrder = in_array($sortOrderInput, ['asc', 'desc'], true)
            ? $sortOrderInput
            : 'asc';

        $clients = $query->orderBy($sortBy, $sortOrder)
            ->paginate(10)
            ->withQueryString();

        return inertia('Clients', [
            'clients' => $clients,
            'file' => fn () => ExportHistory::where('user_id', auth()->id())
                ->where('type', 'clients')
                ->where('status', 'completed')
                ->latest()
                ->first(['id', 'file_path', 'created_at']),
            'filters' => $request->only(['search', 'sortBy', 'sortOrder', 'trashed', 'datePreset']),
        ]);
    }

    /**
     * Store a newly created client.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email:rfc',
                'max:255',
                'unique:clients,email',
            ],
            'phone' => [
                'required',
                'string',
                'min:8',
                'max:25',
                'regex:/^[0-9+\-\s()]+$/',
            ],
            'company' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['phone'] = $this->formatPhoneNumber($validated['phone']);
        $validated['is_active'] = $request->boolean('is_active', true);

        Client::create($validated);

        return redirect()
            ->route('clients')
            ->with('success', 'Client created successfully.');
    }

    public function auditTrail(Request $request): Response
    {
        $activities = CustomActivity::with(['causer:id,name', 'subject'])
            ->where(function ($query) {
                $query->where('subject_type', Client::class)
                    ->orWhereIn('log_name', ['Client', 'clients']);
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

        return Inertia::render('Client/History', [
            'auditTrail' => $activities,
        ]);
    }

    public function show(string $id): Response
    {
        $client = Client::with([
            'projects' => fn ($q) => $q->select(['id', 'client_id', 'name', 'status', 'created_at'])
                ->latest()
                ->limit(10),
        ])->findOrFail($id);

        $activities = CustomActivity::forSubject($client)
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

        return Inertia::render('Client/Show', [
            'client' => $client,
            'auditTrail' => $activities,
        ]);
    }

    /**
     * Update the specified client.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $client = Client::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email:rfc',
                'max:255',
                Rule::unique('clients', 'email')->ignore($client->id),
            ],
            'phone' => [
                'required',
                'string',
                'min:8',
                'max:25',
                'regex:/^[0-9+\-\s()]+$/',
            ],
            'company' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['phone'] = $this->formatPhoneNumber($validated['phone']);
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }

        $client->update($validated);

        return redirect()
            ->route('clients')
            ->with('success', 'Client updated successfully.');
    }

    /**
     * Soft delete the specified client.
     */
    public function destroy(string $id): RedirectResponse
    {
        $client = Client::withTrashed()->findOrFail($id);

        if ($client->trashed()) {
            return redirect()->route('clients')->with('error', 'Client already deleted.');
        }

        $client->delete();

        return redirect()->route('clients')->with('success', 'Client deleted successfully.');
    }

    /**
     * Restore a soft-deleted client.
     */
    public function restore(string $id): RedirectResponse
    {
        $client = Client::onlyTrashed()->findOrFail($id);
        $client->restore();

        return redirect()
            ->route('clients')
            ->with('success', 'Client restored successfully.');
    }

    /**
     * Force delete the client permanently.
     */
    public function forceDelete(string $id): RedirectResponse
    {
        $client = Client::withTrashed()->findOrFail($id);
        if ($client->projects()->withTrashed()->exists()) {
            return redirect()
                ->back()
                ->with('error', 'Cannot permanently delete client with project history.');
        }

        $client->forceDelete();

        return redirect()
            ->route('clients')
            ->with('success', 'Client permanently deleted.');
    }

    /**
     * Format phone number to standard format.
     */
    private function formatPhoneNumber(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        }
        $digits = ltrim($digits, '0');

        if (strlen($digits) < 8 || strlen($digits) > 15) {
            throw ValidationException::withMessages([
                'phone' => 'The phone number must contain between 8 and 15 digits.',
            ]);
        }

        if (strlen($digits) > 7) {
            $formatted = substr($digits, 0, 3).'-'.substr($digits, 3, 4).'-'.substr($digits, 7);
        } elseif (strlen($digits) > 3) {
            $formatted = substr($digits, 0, 3).'-'.substr($digits, 3);
        } else {
            $formatted = $digits;
        }

        return '+62 '.$formatted;
    }

    public function export(Request $request): RedirectResponse
    {
        $allowedFields = ['name', 'email', 'phone', 'company', 'address', 'is_active', 'created_at', 'updated_at'];

        $validated = $request->validate([
            'fields' => ['sometimes', 'array', 'min:1'],
            'fields.*' => ['string', Rule::in($allowedFields)],
        ]);

        $fields = $validated['fields'] ?? $allowedFields;
        $filename = 'clients_'.now()->format('Ymd_His').'_'.Str::random(5).'.xlsx';
        $filePath = "exports/{$filename}";

        $history = ExportHistory::create([
            'user_id' => auth()->id(),
            'type' => 'clients',
            'file_path' => $filePath,
            'status' => 'pending',
        ]);

        try {
            ExportJob::dispatchSync(Client::class, $fields, $filePath, $history->id);
        } catch (Throwable $e) {
            return back()->with('error', 'Failed to export clients. Please try again.');
        }

        activity('Client')
            ->causedBy(auth()->user())
            ->withProperties([
                'note' => "Exported clients ({$filename})",
                'fields' => $fields,
                'file_path' => $filePath,
            ])
            ->log('Exported Clients');

        return back()->with('success', 'Clients exported successfully. Click Download Export to save the file.');
    }

    public function importExcel(Request $request, ExcelImportValidator $validator): RedirectResponse
    {
        $file = $validator->validateUpload($request);

        $requiredFields = ['name', 'email'];
        $optionalFields = ['phone', 'company', 'address', 'is_active'];
        $fields = array_merge($requiredFields, $optionalFields);

        $sheet = $validator->readFirstSheet($file);
        $error = $validator->validateRows($sheet, $requiredFields, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:clients,email'],
            'phone' => ['nullable', 'max:25'],
            'company' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ], 'email');

        if ($error !== null) {
            return to_route('clients')->with('error', $error);
        }

        $filePath = $file->store('imports', 'local');

        try {
            ImportJob::dispatchSync(Client::class, $fields, $filePath, [
                'is_active' => true,
            ]);
        } catch (Throwable $e) {
            return to_route('clients')->with('error', 'Failed to import clients: '.$e->getMessage());
        }

        return to_route('clients')->with('success', 'Clients imported successfully.');
    }
}
