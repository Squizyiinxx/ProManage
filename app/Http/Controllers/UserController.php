<?php

namespace App\Http\Controllers;

use App\Jobs\ExportJob;
use App\Jobs\ImportJob;
use App\Models\CustomActivity;
use App\Models\ExportHistory;
use App\Models\Role;
use App\Models\User;
use App\Services\ExcelImportValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class UserController extends Controller
{
    /**
     * Display a listing of users with filters and sorting.
     */
    public function index(Request $request): Response
    {
        $query = User::query()
            ->select(['id', 'name', 'email', 'is_active', 'created_at', 'deleted_at'])
            ->with(['roles' => function ($query) {
                $query->select('uuid', 'name');
            }])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->input('search').'%';

                return $query->where(function ($q) use ($search) {
                    $q->whereLike('name', $search)
                        ->orWhereLike('email', $search);
                });
            })
            ->when($request->boolean('trashed'), function ($query) {
                return $query->onlyTrashed();
            });

        $allowedSortFields = ['name', 'email', 'created_at', 'is_active'];
        $sortBy = in_array($request->input('sortBy'), $allowedSortFields, true)
            ? $request->input('sortBy')
            : 'name';

        $sortOrderInput = strtolower((string) $request->input('sortOrder', 'asc'));
        $sortOrder = in_array($sortOrderInput, ['asc', 'desc'], true)
            ? $sortOrderInput
            : 'asc';

        $users = $query->orderBy($sortBy, $sortOrder)
            ->paginate(10)
            ->through(function ($user) {
                $user->role = $user->roles->first() ?? null;
                unset($user->roles);

                return $user;
            })
            ->withQueryString();

        return inertia('Users', [
            'users' => $users,
            'file' => fn () => ExportHistory::where('user_id', auth()->id())
                ->where('type', 'users')
                ->where('status', 'completed')
                ->latest()
                ->first(['id', 'file_path', 'created_at']),
            'role' => fn () => Role::select('uuid', 'name')->orderBy('name')->get(),
            'filters' => $request->only(['search', 'sortBy', 'sortOrder', 'trashed']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['required', 'uuid', 'exists:roles,uuid'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $role = Role::where('uuid', $validated['role'])->firstOrFail();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($validated['password']),
        ]);

        $user->email_verified_at = now();
        $user->save();

        $user->syncRoles([$role]);

        return redirect()->route('users')->with('success', 'User created successfully.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['sometimes', 'nullable', 'uuid', 'exists:roles,uuid'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        if ($user->id === auth()->id() && $request->has('is_active') && ! $request->boolean('is_active')) {
            return redirect()->route('users')->with('error', 'You cannot deactivate your own account.');
        }

        if ($request->filled('role')) {
            if (! $request->user()->can('user.assign_role')) {
                abort(403, 'You do not have permission to assign roles.');
            }

            $role = Role::where('uuid', $validated['role'])->firstOrFail();

            if ($user->id === auth()->id() && $user->hasRole('admin') && $role->name !== 'admin') {
                return redirect()->route('users')->with('error', 'You cannot remove your own admin role.');
            }

            $user->syncRoles([$role]);
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }

        $passwordReset = $request->filled('password');
        if ($passwordReset) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        if ($passwordReset) {
            $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

            if (config('session.driver') === 'database' && $user->id !== $request->user()?->id) {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            activity('User')
                ->performedOn($user)
                ->causedBy($request->user())
                ->event('updated')
                ->log(($request->user()?->name ?? 'System').' reset password for User');
        }

        return redirect()->route('users')->with(
            'success',
            $passwordReset ? 'User updated and password reset successfully.' : 'User updated successfully.'
        );
    }

    public function show(string $id): Response
    {
        $user = User::with(['roles:uuid,name'])->findOrFail($id);

        $activities = CustomActivity::forSubject($user)
            ->with('causer:id,name')
            ->latest()
            ->limit(50)
            ->get()
            ->reverse()
            ->values()
            ->map(function ($activity) {
                $props = $activity->properties->toArray();

                $changes = collect($props['attributes'] ?? [])
                    ->reject(fn ($new, $key) => in_array($key, ['password', 'remember_token'], true))
                    ->map(function ($new, $key) use ($props) {
                        $old = $props['old'][$key] ?? null;

                        return [
                            'field' => ucfirst(str_replace('_', ' ', $key)),
                            'from' => $old,
                            'to' => $new,
                        ];
                    })
                    ->values();

                return [
                    'event' => ucfirst((string) $activity->event),
                    'description' => $activity->description ?? '-',
                    'user' => $activity->causer?->name ?? 'System',
                    'date' => $activity->created_at->toDayDateTimeString(),
                    'changes' => $changes,
                ];
            });

        $projects = $user->projects()
            ->select(['id', 'manager_id', 'name', 'status', 'created_at'])
            ->latest()
            ->limit(10)
            ->get();
        $tasks = $user->tasks()
            ->select(['id', 'assigned_to', 'title', 'status', 'priority', 'created_at'])
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('User/Show', [
            'user' => $user,
            'projects' => $projects,
            'tasks' => $tasks,
            'auditTrail' => $activities,
        ]);
    }

    public function auditTrail(Request $request): Response
    {
        $activities = CustomActivity::with(['causer:id,name', 'subject'])
            ->where(function ($query) {
                $query->where('subject_type', User::class)
                    ->orWhere('log_name', 'User');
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

        return Inertia::render('User/History', [
            'auditTrail' => $activities,
        ]);
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $user = User::withTrashed()->findOrFail($id);

        if ($user->id === auth()->id()) {
            return redirect()->route('users')->with('error', 'You cannot delete your own account.');
        }

        if ($user->trashed()) {
            return redirect()->route('users')->with('error', 'User already deleted.');
        }

        $user->delete();

        return redirect()->route('users')->with('success', 'User deleted successfully.');
    }

    public function restore(string $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return redirect()->route('users')->with('success', 'User restored successfully.');
    }

    public function export(Request $request): RedirectResponse
    {
        $allowedFields = ['name', 'email', 'is_active', 'created_at', 'updated_at'];

        $validated = $request->validate([
            'fields' => ['sometimes', 'array', 'min:1'],
            'fields.*' => ['string', Rule::in($allowedFields)],
        ]);

        $fields = $validated['fields'] ?? $allowedFields;
        $filename = 'users_'.now()->format('Ymd_His').'_'.Str::random(5).'.xlsx';
        $filePath = "exports/{$filename}";

        $history = ExportHistory::create([
            'user_id' => auth()->id(),
            'type' => 'users',
            'file_path' => $filePath,
            'status' => 'pending',
        ]);

        try {
            ExportJob::dispatchSync(User::class, $fields, $filePath, $history->id);
        } catch (Throwable $e) {
            return back()->with('error', 'Failed to export users. Please try again.');
        }

        activity('User')
            ->causedBy(auth()->user())
            ->withProperties([
                'note' => "Exported users ({$filename})",
                'fields' => $fields,
                'file_path' => $filePath,
            ])
            ->log('Exported Users');

        return back()->with('success', 'Users exported successfully. Click Download Export to save the file.');
    }

    public function importExcel(Request $request, ExcelImportValidator $validator): RedirectResponse
    {
        $file = $validator->validateUpload($request);

        $requiredFields = ['name', 'email', 'password'];
        $optionalFields = ['is_active'];
        $fields = array_merge($requiredFields, $optionalFields);

        $sheet = $validator->readFirstSheet($file);
        $error = $validator->validateRows($sheet, $requiredFields, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ], 'email');

        if ($error !== null) {
            return to_route('users')->with('error', $error);
        }

        $filePath = $file->store('imports', 'local');

        try {
            ImportJob::dispatchSync(User::class, $fields, $filePath, [
                'is_active' => true,
            ]);
        } catch (Throwable $e) {
            return to_route('users')->with('error', 'Failed to import users: '.$e->getMessage());
        }

        return to_route('users')->with('success', 'Users imported successfully.');
    }
}
