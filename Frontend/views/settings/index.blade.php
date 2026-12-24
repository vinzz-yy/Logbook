@extends('layouts.app')

@section('title', 'System Settings')
@section('page_title', 'System Settings')
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">System Settings</li>
@endsection

@section('content')
    <div class="page-heading">
        <div>
            <h1>System Settings</h1>
            <p>Manage office information, branding, logbook configuration, security, and database backups.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('activities.index') }}" class="btn btn-soft">
                <i class="bi bi-clock-history me-1"></i> Activity Logs
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Please correct the highlighted settings.
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.settings.update') }}" enctype="multipart/form-data" class="needs-validation" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">General settings</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">Office name <span class="req">*</span></label>
                                <input type="text" class="form-control" name="office_name" value="{{ old('office_name', $settings['office_name'] ?? '') }}" required maxlength="255">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Contact number</label>
                                <input type="text" class="form-control" name="office_contact" value="{{ old('office_contact', $settings['office_contact'] ?? '') }}" maxlength="100">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Office address <span class="req">*</span></label>
                                <input type="text" class="form-control" name="office_address" value="{{ old('office_address', $settings['office_address'] ?? '') }}" required maxlength="255">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Email address</label>
                                <input type="email" class="form-control" name="office_email" value="{{ old('office_email', $settings['office_email'] ?? '') }}" maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">System title <span class="req">*</span></label>
                                <input type="text" class="form-control" name="system_name" value="{{ old('system_name', $settings['system_name'] ?? 'DMW Digital Logbook') }}" required maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">System subtitle</label>
                                <input type="text" class="form-control" name="system_subtitle" value="{{ old('system_subtitle', $settings['system_subtitle'] ?? 'San Fernando City, La Union') }}" maxlength="150">
                            </div>
                            <div class="col-12">
                                <label class="form-label">System description</label>
                                <textarea class="form-control" name="system_description" rows="3" maxlength="2000" placeholder="Short description of the logbook system">{{ old('system_description', $settings['system_description'] ?? '') }}</textarea>
                                <div class="form-text">Shown on the public privacy page and in report footers.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Logbook &amp; privacy</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Reference number format <span class="req">*</span></label>
                                <input type="text" class="form-control" name="reference_format" value="{{ old('reference_format', $settings['reference_format'] ?? 'DMW-SFLU-{Y}{m}{d}-{seq}') }}" required maxlength="60">
                                <div class="form-text">Available placeholders: {Y} year, {m} month, {d} day, {seq} daily sequence.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Privacy notice version <span class="req">*</span></label>
                                <input type="text" class="form-control" name="privacy_version" value="{{ old('privacy_version', $settings['privacy_version'] ?? config('privacy.version', '1.2')) }}" required maxlength="20">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kiosk reset (seconds) <span class="req">*</span></label>
                                <input type="number" class="form-control" name="kiosk_return_seconds" value="{{ old('kiosk_return_seconds', $settings['kiosk_return_seconds'] ?? 30) }}" min="5" max="300" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Privacy notice <span class="req">*</span></label>
                                <textarea class="form-control" name="privacy_notice" rows="8" required maxlength="20000">{{ old('privacy_notice', $settings['privacy_notice'] ?? '') }}</textarea>
                                <div class="form-text">Displayed on the public privacy page. Start a line with "## " for a section heading, or "- " for a bullet point.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title">Security &amp; access</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Minimum password length <span class="req">*</span></label>
                                <input type="number" class="form-control" name="password_min_length" value="{{ old('password_min_length', $settings['password_min_length'] ?? 8) }}" min="8" max="32" required>
                                <div class="form-text">Applies to new accounts and password resets.</div>
                            </div>
                            <div class="col-md-8">
                                <div class="alert alert-light border mb-0" style="font-size:.78rem">
                                    <i class="bi bi-shield-lock me-1 text-dmw"></i>
                                    Role-based access is enforced. Super Admins manage users and settings; Admins manage logbook records and reports.
                                    <div class="mt-2 d-flex gap-2 flex-wrap">
                                        <a href="{{ route('super-admin.users.index') }}" class="btn btn-sm btn-soft">User Management</a>
                                        <a href="{{ route('activities.index') }}" class="btn btn-sm btn-soft">Activity Logs</a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex gap-3 flex-wrap text-muted" style="font-size:.75rem">
                                    <span><strong>{{ number_format($stats['users']) }}</strong> total accounts</span>
                                    <span><strong>{{ number_format($stats['super_admins']) }}</strong> super admins</span>
                                    <span><strong>{{ number_format($stats['admins']) }}</strong> admins</span>
                                    <span><strong>{{ number_format($stats['activities']) }}</strong> recorded activities</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Appearance</h2></div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <img src="{{ \App\Models\SystemSetting::logoUrl() }}" alt="Current logo" style="width:130px;height:130px;object-fit:contain">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">System logo</label>
                            <input type="file" class="form-control" name="logo" accept="image/png,image/jpeg,image/webp">
                            <div class="form-text">PNG, JPG, or WEBP up to 2 MB.</div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Theme accent colour</label>
                            <input type="color" class="form-control form-control-color w-100" name="theme_accent" value="{{ old('theme_accent', $settings['theme_accent'] ?? '#0038A8') }}" title="Choose the primary accent colour">
                            <div class="form-text">Applied to buttons, links, and dashboard accents.</div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h2 class="card-title">Notifications</h2></div>
                    <div class="card-body">
                        <input type="hidden" name="notifications_enabled" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="notifications_enabled" name="notifications_enabled" value="1" @checked(old('notifications_enabled', $settings['notifications_enabled'] ?? '1') == '1')>
                            <label class="form-check-label" for="notifications_enabled">Show in-app notifications</label>
                        </div>
                        <div class="form-text">Displays confirmation and error toasts after saving records or changing settings.</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2 class="card-title">Save configuration</h2></div>
                    <div class="card-body">
                        <p class="text-muted" style="font-size:.78rem">Changes are recorded in the activity log. Review the privacy notice with the Data Protection Officer before deployment.</p>
                        <button type="submit" class="btn btn-dmw w-100"><i class="bi bi-save me-1"></i> Save settings</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="card mt-3">
        <div class="card-header">
            <div>
                <h2 class="card-title">Backup &amp; restore</h2>
                <p class="subtitle mb-0">Download a full SQL backup or restore the database from a previous backup file.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="border rounded p-3 h-100">
                        <h3 class="h6 fw-bold mb-2"><i class="bi bi-download me-1 text-dmw"></i> Create a backup</h3>
                        <p class="text-muted mb-3" style="font-size:.78rem">Generates a complete SQL dump of all current records and saves a copy under storage for later download.</p>
                        <form method="POST" action="{{ route('super-admin.settings.backup') }}">
                            @csrf
                            <button type="submit" class="btn btn-dmw">
                                <i class="bi bi-database-down me-1"></i> Download backup now
                            </button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="border rounded p-3 h-100">
                        <h3 class="h6 fw-bold mb-2"><i class="bi bi-upload me-1 text-danger"></i> Restore database</h3>
                        <form method="POST" action="{{ route('super-admin.settings.restore') }}" enctype="multipart/form-data"
                              data-confirm="Restoring will replace current logbook data with the uploaded backup. Continue?"
                              data-confirm-title="Restore database"
                              data-confirm-accept="RESTORE"
                              data-confirm-tone="danger">
                            @csrf
                            <label class="form-label" for="backup_file">SQL backup file</label>
                            <input type="file" class="form-control" id="backup_file" name="backup_file" accept=".sql,.txt" required>
                            <div class="form-text mb-2">Maximum 50 MB. Use a backup generated by this system.</div>
                            <button type="submit" class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i> Restore database</button>
                        </form>
                    </div>
                </div>
            </div>

            <h3 class="h6 fw-bold mt-4 mb-2">Backup history</h3>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Size</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($backups as $backup)
                            @php
                                $size = $backup['size'];
                                $sizeLabel = $size >= 1048576 ? number_format($size / 1048576, 2).' MB' : number_format($size / 1024, 1).' KB';
                            @endphp
                            <tr>
                                <td class="text-nowrap"><i class="bi bi-file-earmark-code me-1 text-muted"></i>{{ $backup['name'] }}</td>
                                <td>{{ $sizeLabel }}</td>
                                <td>{{ \Carbon\Carbon::createFromTimestamp($backup['modified'])->format('M j, Y g:i A') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('super-admin.settings.backup.download', $backup['name']) }}" class="btn btn-sm btn-soft" title="Download" data-no-ajax><i class="bi bi-download"></i></a>
                                        <form method="POST" action="{{ route('super-admin.settings.backup.delete', $backup['name']) }}"
                                              data-confirm="Delete backup {{ $backup['name'] }}?"
                                              data-confirm-title="Delete backup"
                                              data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-soft text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="table-empty">
                                        <i class="bi bi-archive"></i>
                                        <strong>No backups yet</strong>
                                        Create a backup above to keep a recoverable copy of the database.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
