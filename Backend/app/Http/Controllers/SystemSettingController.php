<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SystemSettingController extends Controller
{
    /**
     * Tables removed by the cleanup migration but still present in older
     * downloadable backups. Restore accepts them, then drops them after the
     * backup has been imported so legacy files remain restorable.
     */
    private const RETIRED_TABLES = [
        'office_sections',
        'password_reset_tokens',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    /**
     * Ephemeral framework tables must never be copied into a backup or revived
     * from an uploaded restore file because they contain live session, cache,
     * and rate-limit state.
     */
    private const EPHEMERAL_TABLES = [
        'sessions',
        'cache',
        'cache_locks',
    ];

    public function index()
    {
        $backups = collect(Storage::disk('local')->files('backups'))
            ->filter(fn (string $file) => str_ends_with($file, '.sql'))
            ->map(function (string $file) {
                $modified = Storage::disk('local')->lastModified($file);

                return [
                    'name' => basename($file),
                    'size' => Storage::disk('local')->size($file),
                    'modified' => $modified,
                    'created_at' => Carbon::createFromTimestamp($modified, config('app.timezone')),
                ];
            })
            ->sortByDesc('modified')
            ->values();

        return view('settings.index', [
            'settings' => SystemSetting::allValues(),
            'backups' => $backups,
            'stats' => [
                'users' => User::count(),
                'super_admins' => User::where('role', 'super_admin')->count(),
                'admins' => User::where('role', 'admin')->count(),
                'activities' => ActivityLog::count(),
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request)
    {
        $data = $request->validated();
        $before = SystemSetting::allValues();

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $extension = strtolower((string) $file->extension());

            // Never derive an uploaded file's on-disk extension from the
            // client-supplied filename. A valid image renamed to .php must
            // not become executable under the public web root.
            if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)
                || @getimagesize($file->getPathname()) === false) {
                return back()->withInput()->withErrors([
                    'logo' => 'The logo must be a valid PNG, JPG, JPEG, or WEBP image.',
                ]);
            }

            $name = 'dmw-logo-'.now()->format('YmdHis').'-'.Str::lower(Str::random(12)).'.'.$extension;
            File::ensureDirectoryExists(public_path('uploads/logos'));
            $file->move(public_path('uploads/logos'), $name);
            SystemSetting::put('logo_path', 'uploads/logos/'.$name);
        }

        foreach ([
            'office_name', 'office_address', 'office_contact', 'office_email',
            'system_name', 'system_subtitle', 'system_description',
            'reference_format', 'privacy_version', 'privacy_notice',
            'kiosk_return_seconds', 'password_min_length', 'theme_accent',
            'notifications_enabled',
        ] as $key) {
            if (array_key_exists($key, $data)) {
                SystemSetting::put($key, (string) $data[$key]);
            }
        }

        $after = SystemSetting::allValues();
        $changed = array_keys(array_filter($after, function ($value, $key) use ($before) {
            return ! array_key_exists($key, $before) || (string) $before[$key] !== (string) $value;
        }, ARRAY_FILTER_USE_BOTH));

        ActivityLogger::record(
            'settings_updated',
            'Updated system settings and branding configuration. Fields changed: '.(implode(', ', $changed) ?: 'none').'.',
            null,
            null,
            array_intersect_key($before, array_flip($changed)),
            array_intersect_key($after, array_flip($changed))
        );

        return back()->with('success', 'System settings saved.');
    }

    /**
     * Create a downloadable SQL backup of the current database.
     */
    public function backup()
    {
        Storage::disk('local')->makeDirectory('backups');

        $filename = 'dmw-logbook-'.now()->format('Ymd-His').'.sql';
        Storage::disk('local')->put('backups/'.$filename, $this->dumpDatabase());

        ActivityLogger::record('database_backup', 'Created database backup '.$filename.'.');

        return Storage::disk('local')->download('backups/'.$filename);
    }

    public function downloadBackup(string $file)
    {
        $name = $this->backupName($file);
        $path = 'backups/'.$name;

        abort_unless(Storage::disk('local')->exists($path), 404);

        ActivityLogger::record('database_backup_downloaded', 'Downloaded database backup '.$name.'.');

        return Storage::disk('local')->download($path);
    }

    public function deleteBackup(string $file)
    {
        $name = $this->backupName($file);
        $path = 'backups/'.$name;

        abort_unless(Storage::disk('local')->exists($path), 404);

        Storage::disk('local')->delete($path);

        ActivityLogger::record('database_backup_deleted', 'Deleted database backup '.$name.'.');

        return back()->with('success', 'Backup deleted.');
    }

    private function backupName(string $file): string
    {
        $name = basename(str_replace('\\', '/', $file));

        abort_unless(
            preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.sql$/i', $name) === 1,
            404
        );

        return $name;
    }

    public function restore(Request $request)
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:51200', 'mimes:sql,txt'],
        ]);

        $sql = file_get_contents($request->file('backup_file')->getRealPath());

        if (! is_string($sql) || trim($sql) === '') {
            return back()->with('error', 'The selected file is empty or could not be read.');
        }

        try {
            $safeSql = $this->prepareRestoreSql($sql);
        } catch (\InvalidArgumentException) {
            return back()->with('error', 'The selected file is not a valid DMW Logbook backup.');
        }

        // Keep a known-good snapshot before replacing live data. Restore is
        // destructive by nature, so an automatic recovery point is mandatory.
        $safetyName = 'pre-restore-'.now()->format('Ymd-His').'.sql';

        try {
            Storage::disk('local')->makeDirectory('backups');
            Storage::disk('local')->put('backups/'.$safetyName, $this->dumpDatabase());
        } catch (\Throwable $e) {
            Log::error('Unable to create a pre-restore database backup.', ['error' => $e->getMessage()]);

            return back()->with('error', 'Restore was not started because a safety backup could not be created.');
        }

        try {
            DB::unprepared($safeSql);

            // Backups may predate a schema migration. Apply any pending
            // migrations so restored data is immediately usable.
            Artisan::call('migrate', ['--force' => true]);
            $this->dropRetiredTables();
            SystemSetting::flushCache();
        } catch (\Throwable $e) {
            Log::error('Database restore failed.', ['error' => $e->getMessage()]);

            return back()->with('error', 'Restore failed. A safety backup ('.$safetyName.') was created before the attempt; contact the system administrator.');
        } finally {
            try {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            } catch (\Throwable) {
                // The connection may already be gone; preserve the original
                // restore error and avoid masking it.
            }
        }

        ActivityLogger::record('database_restored', 'Restored the database from an uploaded backup file. Safety backup: '.$safetyName.'.');

        return back()->with('success', 'Database restored successfully. A safety backup ('.$safetyName.') was retained.');
    }

    /**
     * Accept only the statement shapes produced by this application's own
     * dump routine. This prevents an uploaded file from executing arbitrary
     * SQL such as CREATE USER, GRANT, DROP DATABASE or file I/O statements.
     */
    private function validateRestoreSql(string $sql): void
    {
        $currentTables = $this->databaseTables();

        if ($currentTables === []) {
            throw new \InvalidArgumentException('The target database has no tables.');
        }

        $allowedTables = array_values(array_unique(array_merge(
            $currentTables,
            self::RETIRED_TABLES
        )));

        foreach ($this->splitSqlStatements($sql) as $statement) {
            if (preg_match('/^SET\s+FOREIGN_KEY_CHECKS\s*=\s*[01]$/i', $statement) === 1) {
                continue;
            }

            if (preg_match('/^DROP\s+TABLE\s+IF\s+EXISTS\s+`([^`]+)`$/i', $statement, $match) === 1
                && in_array($match[1], $allowedTables, true)) {
                continue;
            }

            if (preg_match('/^CREATE\s+TABLE\s+`([^`]+)`\s*\(/i', $statement, $match) === 1
                && in_array($match[1], $allowedTables, true)) {
                continue;
            }

            if (preg_match('/^INSERT\s+INTO\s+`([^`]+)`\s+VALUES\s*\(/i', $statement, $match) === 1
                && in_array($match[1], $allowedTables, true)) {
                continue;
            }

            throw new \InvalidArgumentException('Unsupported statement in backup file.');
        }
    }

    /**
     * Validate a legacy or current backup, then remove statements that target
     * ephemeral framework tables. Older backups included sessions/cache rows;
     * skipping them keeps those files restorable without importing stale auth
     * state or throttling counters.
     */
    private function prepareRestoreSql(string $sql): string
    {
        $this->validateRestoreSql($sql);

        $kept = [];
        $hasTableStatement = false;

        foreach ($this->splitSqlStatements($sql) as $statement) {
            if (preg_match('/^(?:DROP\s+TABLE\s+IF\s+EXISTS|CREATE\s+TABLE|INSERT\s+INTO)\s+`([^`]+)`/i', $statement, $match) === 1) {
                if (in_array($match[1], self::EPHEMERAL_TABLES, true)) {
                    continue;
                }

                $hasTableStatement = true;
            }

            $kept[] = $statement;
        }

        if (! $hasTableStatement) {
            throw new \InvalidArgumentException('Backup file does not contain restorable tables.');
        }

        return implode(";\n", $kept).";\n";
    }

    private function dropRetiredTables(): void
    {
        foreach (self::RETIRED_TABLES as $table) {
            if (Schema::hasTable($table)) {
                Schema::dropIfExists($table);
            }
        }
    }

    /**
     * Split a SQL file without breaking semicolons inside quoted values, and
     * reject comments so a payload cannot hide a statement from validation.
     *
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $sql = ltrim($sql, "\xEF\xBB\xBF");
        $statements = [];
        $buffer = '';
        $quote = null;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($quote !== null) {
                $buffer .= $char;

                if ($char === '\\') {
                    if ($next !== '') {
                        $buffer .= $next;
                        $i++;
                    }

                    continue;
                }

                if ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $buffer .= $char;

                continue;
            }

            if ($char === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';

                continue;
            }

            if (($char === '-' && $next === '-') || $char === '#' || ($char === '/' && $next === '*')) {
                throw new \InvalidArgumentException('Comments are not allowed in restore files.');
            }

            $buffer .= $char;
        }

        if ($quote !== null) {
            throw new \InvalidArgumentException('Unterminated quoted value in restore file.');
        }

        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }

    /**
     * @return list<string>
     */
    private function databaseTables(): array
    {
        $database = DB::connection()->getDatabaseName();
        $key = 'Tables_in_'.$database;

        return collect(DB::select('SHOW TABLES'))
            ->map(fn ($row) => $row->{$key} ?? array_values((array) $row)[0])
            ->values()
            ->all();
    }

    /**
     * Build a portable SQL dump without depending on mysqldump.
     */
    private function dumpDatabase(): string
    {
        $pdo = DB::connection()->getPdo();
        $database = DB::connection()->getDatabaseName();
        $tables = DB::select('SHOW TABLES');
        $tableKey = 'Tables_in_'.$database;
        $output = "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $name = $table->{$tableKey} ?? array_values((array) $table)[0];

            if (in_array($name, self::EPHEMERAL_TABLES, true)) {
                continue;
            }

            $quotedName = '`'.str_replace('`', '``', $name).'`';
            $createRows = DB::select('SHOW CREATE TABLE '.$quotedName);
            $createSql = $createRows[0]->{'Create Table'} ?? array_values((array) $createRows[0])[1];

            $output .= "DROP TABLE IF EXISTS {$quotedName};\n{$createSql};\n\n";

            foreach (DB::table($name)->get() as $row) {
                $values = [];

                foreach ((array) $row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } elseif (is_int($value) || is_float($value)) {
                        $values[] = (string) $value;
                    } else {
                        $values[] = $pdo->quote((string) $value);
                    }
                }

                $output .= "INSERT INTO {$quotedName} VALUES (".implode(',', $values).");\n";
            }

            $output .= "\n";
        }

        return $output."SET FOREIGN_KEY_CHECKS=1;\n";
    }
}
