<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'in:admin,super_admin'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $search = trim((string) ($validated['search'] ?? '')) ?: null;
        $role = $validated['role'] ?? null;
        $status = $validated['status'] ?? null;

        $users = User::query()
            ->when($search, function ($q, $term) {
                $term = '%'.trim($term).'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($role, fn ($q, $role) => $q->where('role', $role))
            ->when($status, fn ($q, $status) => $q->where('status', $status))
            ->orderByRaw("role = 'super_admin' desc")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'stats' => [
                'total' => User::count(),
                'super_admins' => User::where('role', 'super_admin')->count(),
                'admins' => User::where('role', 'admin')->count(),
                'inactive' => User::where('status', 'inactive')->count(),
            ],
        ]);
    }

    public function show(User $user)
    {
        $activities = ActivityLog::with('user')
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(20);

        return view('users.show', [
            'user' => $user,
            'activities' => $activities,
            'stats' => [
                'processed' => $user->logbookEntries()->count(),
                'status_changes' => $user->statusChanges()->count(),
                'activities' => $user->activityLogs()->count(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->validated();
        $user = User::create($data);

        ActivityLogger::record(
            'admin_created',
            'Created '.$user->role_label.' account for '.$user->name.' ('.$user->username.').',
            $user,
            null,
            null,
            $user->only(['name', 'username', 'email', 'contact_number', 'role', 'status'])
        );

        return redirect()->route('super-admin.users.index')->with('success', 'Administrative account created.');
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        if ($user->is(auth()->user()) && ($data['role'] !== $user->role || $data['status'] !== $user->status)) {
            return back()->withErrors(['role' => 'You cannot change your own role or deactivate your own account.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $before = $user->only(['name', 'username', 'email', 'contact_number', 'role', 'status']);
        $wasActive = $user->isActive();
        $passwordChanged = filled($data['password'] ?? null);
        $changes = [];
        foreach (array_keys($before) as $field) {
            if (($data[$field] ?? null) != $user->{$field}) {
                $changes[] = $field;
            }
        }

        $user->update($data);
        $deactivated = $wasActive && ! $user->isActive();

        if ($passwordChanged || $deactivated) {
            $user->forceFill(['remember_token' => null])->save();
            $this->revokeSessions($user, $user->is(auth()->user()));
        }

        $changedFields = implode(', ', $changes) ?: ($passwordChanged ? 'password' : 'none');

        ActivityLogger::record(
            'admin_updated',
            'Updated account '.$user->name.' ('.$user->username.'). Fields changed: '.$changedFields,
            $user,
            null,
            $before,
            $user->only(array_keys($before))
        );

        return redirect()->route('super-admin.users.index')->with('success', 'Account updated.');
    }

    public function toggle(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $before = ['status' => $user->status];
        $user->update(['status' => $user->isActive() ? 'inactive' : 'active']);

        if (! $user->isActive()) {
            $user->forceFill(['remember_token' => null])->save();
            $this->revokeSessions($user);
        }

        ActivityLogger::record(
            $user->isActive() ? 'account_activated' : 'account_deactivated',
            ($user->isActive() ? 'Activated' : 'Deactivated').' account '.$user->username.'.',
            $user,
            null,
            $before,
            ['status' => $user->status]
        );

        return back()->with('success', 'Account '.($user->isActive() ? 'activated' : 'deactivated').'.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $min = max(8, (int) SystemSetting::get('password_min_length', '8'));

        $data = $request->validate([
            'password' => ['required', 'string', 'max:255', Password::min($min)->mixedCase()->numbers()->symbols(), 'confirmed'],
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => null,
        ])->save();

        $this->revokeSessions($user, $user->is(auth()->user()));

        ActivityLogger::record('password_reset', 'Reset password for account '.$user->username.'.', $user);

        return redirect()->route('super-admin.users.index')->with('success', 'Password reset for '.$user->name.'.');
    }

    /**
     * A password change or deactivation must not leave older sessions usable.
     */
    private function revokeSessions(User $user, bool $keepCurrent = false): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $query = DB::table(config('session.table', 'sessions'))->where('user_id', $user->id);

        if ($keepCurrent) {
            $query->where('id', '!=', session()->getId());
        }

        $query->delete();
    }
}
