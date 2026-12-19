@extends('layouts.app')

@php
    $oldEditId = old('edit_user_id');
    $reopenEdit = $errors->any() && is_scalar($oldEditId) && (string) $oldEditId !== '';
    $reopenEditId = $reopenEdit ? (string) $oldEditId : '';

    $oldResetId = old('reset_user_id');
    $reopenReset = $errors->any() && is_scalar($oldResetId) && (string) $oldResetId !== '';
    $reopenResetId = $reopenReset ? (string) $oldResetId : '';
    $oldResetName = old('reset_user_name');
    $reopenResetName = is_scalar($oldResetName) ? (string) $oldResetName : '';
@endphp

@section('title', 'User Management')
@section('page_title', 'User Management')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">User Management</li>
@endsection

@section('content')
    <div class="page-heading">
        <div>
            <h1>Administrative Accounts</h1>
            <p>Create, update, deactivate, and secure DMW staff accounts. Super Admin access only.</p>
        </div>
        <button type="button" class="btn btn-dmw" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="bi bi-person-plus me-1"></i> Create account
        </button>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon"><i class="bi bi-people"></i></span><div><div class="kpi-label">Total accounts</div><div class="kpi-value">{{ $stats['total'] }}</div></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon gold"><i class="bi bi-shield-check"></i></span><div><div class="kpi-label">Super Admins</div><div class="kpi-value">{{ $stats['super_admins'] }}</div></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon"><i class="bi bi-person-badge"></i></span><div><div class="kpi-label">Admins</div><div class="kpi-value">{{ $stats['admins'] }}</div></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card"><span class="kpi-icon red"><i class="bi bi-person-dash"></i></span><div><div class="kpi-label">Inactive</div><div class="kpi-value">{{ $stats['inactive'] }}</div></div></div>
        </div>
    </div>

    <div class="card table-card">
        <form method="GET" action="{{ route('super-admin.users.index') }}" class="p-3 border-bottom">
            <div class="filter-bar">
                <div>
                    <label class="form-label" for="search">Search accounts</label>
                    <div class="search-input">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" id="search" name="search" value="{{ $search }}" placeholder="Name, username, or email">
                    </div>
                </div>
                <div>
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="">All roles</option>
                        <option value="super_admin" @selected(request('role') === 'super_admin')>Super Admin</option>
                        <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="d-flex align-items-end gap-2 filter-actions">
                    <button class="btn btn-dmw flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="{{ route('super-admin.users.index') }}" class="btn btn-soft"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table users-table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Role</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Last sign-in</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar">{{ $user->initials }}</span>
                                    <div>
                                        <a href="{{ route('super-admin.users.show', $user) }}" class="client-name text-decoration-none">{{ $user->name }}</a>
                                        <div class="client-sub">{{ $user->username }} &bull; {{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="role-chip {{ $user->role }}">{{ $user->role_label }}</span></td>
                            <td class="text-nowrap">{{ $user->contact_number ?? '—' }}</td>
                            <td>
                                <span class="status-badge {{ $user->isActive() ? 'completed' : 'cancelled' }}">
                                    {{ $user->isActive() ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-nowrap">{{ $user->last_login_at?->format('M j, Y g:i A') ?? 'Never' }}</td>
                            <td class="text-nowrap">{{ $user->created_at?->format('M j, Y') }}</td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-soft" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                            aria-label="Actions for {{ $user->name }}"
                                            data-bs-popper-config='{"strategy":"fixed","modifiers":[{"name":"preventOverflow","options":{"boundary":"viewport","rootBoundary":"viewport"}},{"name":"flip","options":{"boundary":"viewport"}}]}'>
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li>
                                            <button type="button" class="dropdown-item" data-edit-user
                                                    data-user="{{ json_encode($user->only(['id', 'name', 'username', 'email', 'contact_number', 'role', 'status'])) }}">
                                                <i class="bi bi-pencil-square"></i> Edit account
                                            </button>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item" data-reset-user
                                                    data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}">
                                                <i class="bi bi-key"></i> Reset password
                                            </button>
                                        </li>
                                        <li><a class="dropdown-item" href="{{ route('super-admin.users.show', $user) }}"><i class="bi bi-clock-history"></i> Account activity</a></li>
                                        @if (! $user->is(auth()->user()))
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form method="POST" action="{{ route('super-admin.users.toggle', $user) }}"
                                                      data-confirm="{{ $user->isActive() ? 'Deactivate' : 'Activate' }} the account of {{ $user->name }}?"
                                                      data-confirm-title="Change account status">
                                                    @csrf
                                                    <button class="dropdown-item {{ $user->isActive() ? 'text-danger' : '' }}">
                                                        <i class="bi {{ $user->isActive() ? 'bi-person-dash' : 'bi-person-check' }}"></i>
                                                        {{ $user->isActive() ? 'Deactivate account' : 'Activate account' }}
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="table-empty"><i class="bi bi-person-x"></i><strong>No accounts found</strong></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top">
                <span class="text-muted" style="font-size:.72rem">Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- Create account --}}
    <div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('super-admin.users.store') }}" class="needs-validation" novalidate>
                    @csrf
                    <div class="modal-header">
                        <div><h5 class="modal-title" id="createUserModalLabel">Create administrative account</h5><p class="subtitle">Passwords are hashed with bcrypt.</p></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full name <span class="req">*</span></label>
                                <input type="text" class="form-control" name="name" value="{{ old('name') }}" required maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Username <span class="req">*</span></label>
                                <input type="text" class="form-control" name="username" value="{{ old('username') }}" required maxlength="50" pattern="[A-Za-z0-9_\-]+">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email address <span class="req">*</span></label>
                                <input type="email" class="form-control" name="email" value="{{ old('email') }}" required maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact number</label>
                                <input type="text" class="form-control" name="contact_number" value="{{ old('contact_number') }}" maxlength="30">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Role <span class="req">*</span></label>
                                <select class="form-select" name="role" required>
                                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                                    <option value="super_admin" @selected(old('role') === 'super_admin')>Super Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Account status <span class="req">*</span></label>
                                <select class="form-select" name="status" required>
                                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password <span class="req">*</span></label>
                                <input type="password" class="form-control" name="password" required minlength="8">
                                <div class="form-text">Minimum 8 characters.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm password <span class="req">*</span></label>
                                <input type="password" class="form-control" name="password_confirmation" required minlength="8">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dmw"><i class="bi bi-person-plus me-1"></i>Create account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit account --}}
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form method="POST" id="editUserForm" action="#" class="needs-validation" novalidate>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="edit_user_id" id="editUserId" value="{{ $reopenEditId }}">
                    <div class="modal-header">
                        <div><h5 class="modal-title" id="editUserModalLabel">Edit administrative account</h5><p class="subtitle">Leave the password blank to keep the current one.</p></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Full name <span class="req">*</span></label><input type="text" class="form-control" name="name" id="editName" value="{{ $reopenEdit ? old('name') : '' }}" required maxlength="255"></div>
                            <div class="col-md-6"><label class="form-label">Username <span class="req">*</span></label><input type="text" class="form-control" name="username" id="editUsername" value="{{ $reopenEdit ? old('username') : '' }}" required maxlength="50"></div>
                            <div class="col-md-6"><label class="form-label">Email address <span class="req">*</span></label><input type="email" class="form-control" name="email" id="editEmail" value="{{ $reopenEdit ? old('email') : '' }}" required maxlength="255"></div>
                            <div class="col-md-6"><label class="form-label">Contact number</label><input type="text" class="form-control" name="contact_number" id="editContact" value="{{ $reopenEdit ? old('contact_number') : '' }}" maxlength="30"></div>
                            <div class="col-md-6"><label class="form-label">Role <span class="req">*</span></label>
                                <select class="form-select" name="role" id="editRole" required>
                                    <option value="admin" @selected($reopenEdit && old('role') === 'admin')>Admin</option>
                                    <option value="super_admin" @selected($reopenEdit && old('role') === 'super_admin')>Super Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label">Account status <span class="req">*</span></label>
                                <select class="form-select" name="status" id="editStatus" required>
                                    <option value="active" @selected($reopenEdit && old('status') === 'active')>Active</option>
                                    <option value="inactive" @selected($reopenEdit && old('status') === 'inactive')>Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label">New password</label><input type="password" class="form-control" name="password" minlength="8"><div class="form-text">Minimum 8 characters.</div></div>
                            <div class="col-md-6"><label class="form-label">Confirm new password</label><input type="password" class="form-control" name="password_confirmation" minlength="8"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dmw"><i class="bi bi-save me-1"></i>Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Reset password --}}
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="resetPasswordForm" action="#" class="needs-validation" novalidate>
                    @csrf
                    <input type="hidden" name="reset_user_id" id="resetUserId" value="{{ $reopenResetId }}">
                    <input type="hidden" name="reset_user_name" id="resetUserNameValue" value="{{ $reopenResetName }}">
                    <div class="modal-header">
                        <div><h5 class="modal-title" id="resetPasswordModalLabel">Reset password</h5><p class="subtitle" id="resetUserName">{{ $reopenResetName !== '' ? $reopenResetName : '—' }}</p></div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">New password <span class="req">*</span></label>
                            <input type="password" class="form-control" name="password" required minlength="8">
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Confirm new password <span class="req">*</span></label>
                            <input type="password" class="form-control" name="password_confirmation" required minlength="8">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dmw"><i class="bi bi-key me-1"></i>Reset password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
            const resetModal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
            const editForm = document.getElementById('editUserForm');
            const resetForm = document.getElementById('resetPasswordForm');
            const updateUrlTemplate = @json(route('super-admin.users.update', ['user' => '__USER__']));
            const resetUrlTemplate = @json(route('super-admin.users.password', ['user' => '__USER__']));

            function accountUrl(template, id) {
                return template.replace('__USER__', encodeURIComponent(String(id)));
            }

            document.querySelectorAll('[data-edit-user]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const user = JSON.parse(button.dataset.user);
                    editForm.action = accountUrl(updateUrlTemplate, user.id);
                    document.getElementById('editUserId').value = user.id;
                    document.getElementById('editName').value = user.name || '';
                    document.getElementById('editUsername').value = user.username || '';
                    document.getElementById('editEmail').value = user.email || '';
                    document.getElementById('editContact').value = user.contact_number || '';
                    document.getElementById('editRole').value = user.role;
                    document.getElementById('editStatus').value = user.status;
                    editModal.show();
                });
            });

            document.querySelectorAll('[data-reset-user]').forEach(function (button) {
                button.addEventListener('click', function () {
                    resetForm.action = accountUrl(resetUrlTemplate, button.dataset.userId);
                    document.getElementById('resetUserId').value = button.dataset.userId;
                    document.getElementById('resetUserNameValue').value = button.dataset.userName || '';
                    document.getElementById('resetUserName').textContent = button.dataset.userName || '—';
                    resetModal.show();
                });
            });

            @if ($reopenEdit)
                editForm.action = accountUrl(updateUrlTemplate, @json($reopenEditId));
                editModal.show();
            @elseif ($errors->any() && old('username'))
                new bootstrap.Modal(document.getElementById('createUserModal')).show();
            @endif

            @if ($reopenReset)
                resetForm.action = accountUrl(resetUrlTemplate, @json($reopenResetId));
                resetModal.show();
            @endif
        })();
    </script>
@endpush
