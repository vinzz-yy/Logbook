<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SystemSettingController;
use App\Models\Client;
use App\Models\LogbookEntry;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VisitPurpose;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CleanupRegressionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_retired_tables_are_absent_but_status_history_is_retained(): void
    {
        foreach (['office_sections', 'password_reset_tokens', 'jobs', 'job_batches', 'failed_jobs'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Expected table {$table} to be removed.");
        }

        $this->assertTrue(Schema::hasTable('visit_status_histories'));
    }

    public function test_login_page_loads_validation_before_auth_script(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        $html = $response->getContent();
        $validationPosition = strpos($html, 'js/validation.js');
        $authPosition = strpos($html, 'js/auth.js');

        $this->assertNotFalse($validationPosition);
        $this->assertNotFalse($authPosition);
        $this->assertLessThan($authPosition, $validationPosition);
    }

    public function test_malformed_worker_types_do_not_throw_when_rendering_label(): void
    {
        $client = Client::create([
            'first_name' => 'Malformed',
            'last_name' => 'Worker',
            'contact_number' => '09170000000',
            'worker_types' => ['land_based'],
        ]);

        // Simulate legacy/corrupt JSON that decodes to a scalar instead of an array.
        DB::table('clients')
            ->where('id', $client->id)
            ->update(['worker_types' => json_encode('land_based')]);

        $client->refresh();

        $this->assertSame('Not recorded', $client->worker_type_label);
    }

    public function test_report_export_links_cannot_be_overridden_by_query_format(): void
    {
        $superadmin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($superadmin)->get(route('reports.index', [
            'type' => 'all',
            'format' => 'csv',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('/reports/export/pdf?type=all', $response->getContent());
    }

    public function test_report_print_view_renders_with_sort_filters(): void
    {
        $superadmin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($superadmin)->get(route('reports.print', [
            'type' => 'all',
            'sort' => 'client',
            'direction' => 'asc',
        ]));

        $response->assertOk();
        $response->assertSee('Client name');
    }

    public function test_edit_account_validation_reopens_edit_modal_with_old_values(): void
    {
        $superadmin = User::where('role', 'super_admin')->firstOrFail();
        $user = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($superadmin)
            ->from(route('super-admin.users.index'))
            ->put(route('super-admin.users.update', $user), [
                'edit_user_id' => (string) $user->id,
                'name' => 'Updated Name',
                'username' => $user->username,
                'email' => 'not-an-email',
                'contact_number' => $user->contact_number,
                'role' => $user->role,
                'status' => $user->status,
            ]);

        $response->assertRedirect(route('super-admin.users.index'));
        $response->assertSessionHasErrors('email');

        $page = $this->actingAs($superadmin)->get(route('super-admin.users.index'));
        $page->assertOk();
        $page->assertSee('editModal.show()', false);
        $page->assertSee('value="Updated Name"', false);
        $page->assertSee('value="not-an-email"', false);
    }

    public function test_register_entry_points_are_labelled_start_logbook(): void
    {
        foreach ([route('home'), route('login'), route('privacy')] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('Start Logbook');
            $response->assertDontSee('Go to Personal Logbook');
            $response->assertDontSee('Start Personal Logbook');
        }
    }

    public function test_registration_uses_worker_dropdown_and_location_selects(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('data-capitalize-text', false);
        $response->assertSee('id="workerDropdownToggle"', false);
        $response->assertSee('data-bs-auto-close="outside"', false);
        $response->assertSee('id="worker_land_based"', false);
        $response->assertSee('id="worker_sea_based"', false);
        $response->assertSee('<select class="form-select" id="visit_purpose_id" name="visit_purpose_id" required>', false);
        $response->assertSee('<select class="form-select" id="visit_province" name="visit_province" required>', false);
        $response->assertSee('<select class="form-select" id="visit_municipality" name="visit_municipality" required>', false);
        $response->assertSee('<select class="form-select" id="visit_barangay" name="visit_barangay" required>', false);
        $response->assertDontSee('list="provinceOptions"', false);
        $response->assertDontSee('list="municipalityOptions"', false);
        $response->assertDontSee('list="barangayOptions"', false);
    }

    public function test_registration_title_cases_text_values_before_saving(): void
    {
        $purpose = VisitPurpose::where('purpose_name', 'Other')->first();
        $this->assertNotNull($purpose, 'Expected an Other purpose option.');

        $token = bin2hex(random_bytes(3));
        $contact = '0917'.str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);

        $response = $this->post(route('register.store'), [
            'first_name' => 'vince'.$token,
            'middle_name' => "o'connor",
            'last_name' => 'DELA CRUZ '.$token,
            'suffix' => '',
            'sex' => 'male',
            'age' => '30',
            'contact_number' => $contact,
            'worker_types' => ['land_based', 'sea_based'],
            'visit_purpose_id' => $purpose->id,
            'other_purpose' => 'ATTEND SEMINAR',
            'visit_province' => 'La Union',
            'visit_municipality' => 'san fernando',
            'visit_barangay' => 'Barangay 3',
            'privacy' => '1',
        ]);

        $response->assertSessionHasNoErrors();

        $client = Client::query()
            ->where('first_name', 'Vince'.$token)
            ->where('last_name', 'Dela Cruz '.$token)
            ->first();

        $this->assertNotNull($client);
        $this->assertSame("O'Connor", $client->middle_name);

        $entry = LogbookEntry::where('client_id', $client->id)->latest('id')->firstOrFail();
        $this->assertSame('Attend Seminar', $entry->other_purpose);
        $this->assertSame('San Fernando City', $entry->visit_municipality);
    }

    public function test_registration_enforces_contact_and_age_limits(): void
    {
        $purpose = VisitPurpose::where('purpose_name', 'Other')->firstOrFail();

        $payload = [
            'first_name' => 'Limit',
            'middle_name' => '',
            'last_name' => 'Validation',
            'suffix' => '',
            'sex' => 'male',
            'age' => '30',
            'contact_number' => '0917 123 4567',
            'worker_types' => ['land_based'],
            'visit_purpose_id' => $purpose->id,
            'other_purpose' => 'Attend Seminar',
            'visit_province' => 'La Union',
            'visit_municipality' => 'Bauang',
            'visit_barangay' => 'Poblacion',
            'privacy' => '1',
        ];

        $overlongContact = $this->from(route('register'))->post(route('register.store'), array_merge($payload, [
            'contact_number' => '09123232323232323',
        ]));

        $overlongContact->assertRedirect(route('register'));
        $overlongContact->assertSessionHasErrors([
            'contact_number' => 'The contact number is invalid. It must not exceed 11 digits.',
        ]);
        $this->assertFalse(Client::where('first_name', 'Limit')->where('last_name', 'Validation')->exists());

        $overlongAge = $this->from(route('register'))->post(route('register.store'), array_merge($payload, [
            'age' => '1000',
        ]));

        $overlongAge->assertRedirect(route('register'));
        $overlongAge->assertSessionHasErrors([
            'age' => 'Age is invalid. Enter a valid age from 0 to 120.',
        ]);
        $this->assertFalse(Client::where('first_name', 'Limit')->where('last_name', 'Validation')->exists());
    }

    public function test_registration_validation_markup_and_locked_visit_datetime(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('data-confirm-title="Save Logbook"', false);
        $response->assertSee('data-confirm-accept="SAVE LOGBOOK"', false);
        $response->assertSee('Save Logbook');
        $response->assertSee('id="validationModal"', false);
        $response->assertSee('modal-header-dmw', false);
        $response->assertSee('The contact number is invalid. It must not exceed 11 digits.');
        $response->assertSee('Age is invalid. Enter an age from 0 to 120.');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*id="visit_date_display"[^>]*\bdisabled\b[^>]*>/s', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="visit_time_display"[^>]*\bdisabled\b[^>]*>/s', $html);
    }

    public function test_backup_history_displays_creation_time_in_app_timezone(): void
    {
        Storage::fake('local');

        $createdAt = Carbon::parse('2026-12-24 10:00:23', 'Asia/Manila');
        $path = Storage::disk('local')->path('backups/test-backup.sql');
        Storage::disk('local')->put('backups/test-backup.sql', '-- test backup');
        touch($path, $createdAt->timestamp);

        $this->assertSame($createdAt->timestamp, Storage::disk('local')->lastModified('backups/test-backup.sql'));

        $superadmin = User::where('role', 'super_admin')->firstOrFail();
        $response = $this->actingAs($superadmin)->get(route('super-admin.settings.index'));

        $response->assertOk();
        $response->assertSee('test-backup.sql');
        $response->assertSee('Dec 24, 2026 10:00 AM');
        $response->assertDontSee('Dec 24, 2026 2:00 AM');
    }

    public function test_report_date_filters_are_editable_and_filter_all_records(): void
    {
        $superadmin = User::where('role', 'super_admin')->firstOrFail();

        $response = $this->actingAs($superadmin)->get(route('reports.index', [
            'type' => 'all',
            'start' => '2026-12-01',
            'end' => '2026-12-24',
        ]));

        $response->assertOk();
        $html = $response->getContent();

        foreach (['reportStart', 'reportEnd'] as $id) {
            $this->assertMatchesRegularExpression('/<input[^>]*id="'.$id.'"[^>]*>/s', $html);

            preg_match('/<input[^>]*id="'.$id.'"[^>]*>/s', $html, $match);
            $this->assertStringNotContainsString('disabled', $match[0]);
        }

        $response->assertSee('value="2026-12-01"', false);
        $response->assertSee('value="2026-12-24"', false);
    }

    public function test_logbook_and_reports_offer_alphabetical_client_sorting(): void
    {
        $superadmin = User::where('role', 'super_admin')->firstOrFail();

        $logbook = $this->actingAs($superadmin)->get(route('logbook.index'));
        $logbook->assertOk();
        $logbook->assertDontSee('Export CSV');
        $logbook->assertDontSee(route('logbook.export'), false);
        $logbook->assertSee('Sort client');
        $logbook->assertSee('A to Z');
        $logbook->assertSee('Z to A');
        $this->assertMatchesRegularExpression(
            '/href="[^"]*logbook\?[^"]*sort=client(?:&amp;|&)direction=asc[^"]*"/',
            $logbook->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/href="[^"]*logbook\?[^"]*sort=client(?:&amp;|&)direction=desc[^"]*"/',
            $logbook->getContent()
        );

        $ascending = $this->actingAs($superadmin)->get(route('logbook.index', [
            'sort' => 'client',
            'direction' => 'asc',
        ]));
        $descending = $this->actingAs($superadmin)->get(route('logbook.index', [
            'sort' => 'client',
            'direction' => 'desc',
        ]));

        $this->assertClientOrder($ascending->viewData('entries')->getCollection(), false);
        $this->assertClientOrder($descending->viewData('entries')->getCollection(), true);
        $ascending->assertSee('aria-current="true"', false);

        $reports = $this->actingAs($superadmin)->get(route('reports.index', [
            'type' => 'all',
            'start' => '2026-12-01',
            'end' => '2026-12-24',
        ]));
        $reports->assertOk();
        $reports->assertSee('Sort client');
        $reports->assertSee('A to Z');
        $reports->assertSee('Z to A');

        foreach (['asc', 'desc'] as $direction) {
            $this->assertMatchesRegularExpression(
                '/href="[^"]*reports\?[^"]*start=2026-12-01[^"]*end=2026-12-24[^"]*sort=client(?:&amp;|&)direction='.$direction.'[^"]*"/',
                $reports->getContent()
            );
        }

        $reportWithSort = $this->actingAs($superadmin)->get(route('reports.index', [
            'type' => 'all',
            'sort' => 'client',
            'direction' => 'asc',
        ]));
        $this->assertClientOrder($reportWithSort->viewData('report')['entries']->getCollection(), false);
    }

    /**
     * @param  iterable<int, LogbookEntry>  $entries
     */
    private function assertClientOrder(iterable $entries, bool $descending): void
    {
        $keys = [];

        foreach ($entries as $entry) {
            $keys[] = strtolower(trim($entry->client->last_name.'|'.$entry->client->first_name));
        }

        $this->assertNotEmpty($keys);

        for ($index = 1, $count = count($keys); $index < $count; $index++) {
            $comparison = strcmp($keys[$index - 1], $keys[$index]);

            if ($descending) {
                $this->assertGreaterThanOrEqual(0, $comparison);
            } else {
                $this->assertLessThanOrEqual(0, $comparison);
            }
        }
    }

    public function test_san_fernando_labels_use_san_fernando_city(): void
    {
        foreach ([route('home'), route('login'), route('privacy')] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('San Fernando City, La Union');
            $response->assertDontSee('San Fernando, La Union');
        }
    }

    public function test_municipality_options_exclude_la_trinidad_and_baguio_and_canonicalize_san_fernando(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('<option value="San Fernando City"', $html);
        $this->assertStringNotContainsString('<option value="san fernando"', $html);
        $this->assertStringNotContainsString('La Trinidad', $html);
        $this->assertStringNotContainsString('Baguio', $html);
        $this->assertStringContainsString('"San Fernando City":[', $html);
    }

    public function test_edit_form_preserves_saved_location_selections(): void
    {
        $entry = LogbookEntry::query()
            ->whereNotNull('visit_province')
            ->whereNotNull('visit_municipality')
            ->whereNotNull('visit_barangay')
            ->first();

        $this->assertNotNull($entry, 'Expected at least one seeded logbook entry with location data.');

        $response = $this->withSession([
            'logbook_access.'.$entry->reference_number => true,
        ])->get(route('register.edit', $entry->reference_number));

        $response->assertOk();
        $html = $response->getContent();

        $savedValues = [
            'visit_province' => $entry->visit_province,
            'visit_municipality' => $entry->visit_municipality,
            'visit_barangay' => $entry->visit_barangay,
        ];

        foreach ($savedValues as $field => $value) {
            $pattern = '/<select[^>]*id="'.preg_quote($field, '/').'"[^>]*>.*?'
                .'<option value="'.preg_quote(e($value), '/').'"\s+selected>/s';

            $this->assertMatchesRegularExpression($pattern, $html, "Expected {$field} to keep its saved selection on edit.");
        }
    }

    public function test_throttle_limits_are_isolated_per_route(): void
    {
        Cache::flush();

        $superadmin = User::where('role', 'super_admin')->firstOrFail();
        $entryId = LogbookEntry::query()->value('id');
        $this->assertNotNull($entryId);

        // Five print requests are within the print limit, but would consume the
        // shared authenticated bucket for the 5/min settings restore endpoint.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->actingAs($superadmin)
                ->get(route('logbook.print', ['logbook' => $entryId]))
                ->assertOk();
        }

        $response = $this->actingAs($superadmin)
            ->from(route('super-admin.settings.index'))
            ->post(route('super-admin.settings.restore'), []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('backup_file');
    }

    public function test_restore_validator_accepts_legacy_retired_tables_and_rejects_unknown_ones(): void
    {
        $controller = new SystemSettingController;
        $method = new \ReflectionMethod($controller, 'validateRestoreSql');
        $method->setAccessible(true);

        $legacySql = <<<'SQL'
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (`id` bigint unsigned NOT NULL);
INSERT INTO `jobs` VALUES (1);
SET FOREIGN_KEY_CHECKS=1;
SQL;

        $method->invoke($controller, $legacySql);
        $this->addToAssertionCount(1);

        $this->expectException(\InvalidArgumentException::class);

        $method->invoke($controller, <<<'SQL'
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE `not_a_real_table` (`id` int);
SET FOREIGN_KEY_CHECKS=1;
SQL);
    }

    public function test_logo_url_rejects_external_or_traversal_paths(): void
    {
        $original = SystemSetting::get('logo_path', 'ui/logo/dmw-logo.png');
        SystemSetting::flushCache();

        try {
            foreach ([
                'https://evil.example/logo.png',
                '//evil.example/logo.png',
                'javascript:alert(1)',
                'ui/../../.env',
                'assets/../../.env',
                'uploads/logos/../evil.png',
                'ui/logo/missing.png',
            ] as $unsafePath) {
                SystemSetting::put('logo_path', $unsafePath);

                $url = SystemSetting::logoUrl();

                $this->assertStringContainsString('/assets/ui/logo/dmw-logo.png', $url);
                $this->assertStringNotContainsString('evil.example', $url);
                $this->assertStringNotContainsString('javascript:', $url);
            }

            SystemSetting::put('logo_path', 'assets/images/dmw-logo.png');

            $url = SystemSetting::logoUrl();
            $this->assertStringContainsString('/assets/images/dmw-logo.png', $url);
        } finally {
            SystemSetting::put('logo_path', $original);
            SystemSetting::flushCache();
        }
    }

    public function test_restore_preparation_strips_legacy_session_and_cache_tables(): void
    {
        $controller = new SystemSettingController;
        $method = new \ReflectionMethod($controller, 'prepareRestoreSql');
        $method->setAccessible(true);

        $sql = <<<'SQL'
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (`id` varchar(255) NOT NULL);
INSERT INTO `sessions` VALUES ('old-session');
DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (`key` varchar(255) NOT NULL);
INSERT INTO `cache` VALUES ('old-cache');
DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (`id` bigint unsigned NOT NULL);
INSERT INTO `jobs` VALUES (1);
SET FOREIGN_KEY_CHECKS=1;
SQL;

        $prepared = $method->invoke($controller, $sql);

        $this->assertStringContainsString('`jobs`', $prepared);
        $this->assertStringNotContainsString('`sessions`', $prepared);
        $this->assertStringNotContainsString('`cache`', $prepared);
        $this->assertStringContainsString('old-session', $sql);
    }

    public function test_login_intended_url_requires_exact_same_origin(): void
    {
        $controller = new AuthController;
        $method = new \ReflectionMethod($controller, 'isSafeIntendedUrl');
        $method->setAccessible(true);
        $request = Request::create('http://localhost/login', 'GET');

        $this->assertTrue($method->invoke($controller, $request, 'http://localhost/logbook'));
        $this->assertTrue($method->invoke($controller, $request, '/logbook?page=2'));
        $this->assertFalse($method->invoke($controller, $request, 'http://localhost:9999/logbook'));
        $this->assertFalse($method->invoke($controller, $request, 'https://localhost/logbook'));
        $this->assertFalse($method->invoke($controller, $request, '//localhost/logbook'));
        $this->assertFalse($method->invoke($controller, $request, 'http://evil.example/logbook'));
    }

    public function test_starting_new_registration_clears_previous_record_access(): void
    {
        $response = $this->withSession([
            'logbook_access' => ['OLD-REFERENCE' => true],
        ])->get(route('register'));

        $response->assertOk();
        $response->assertSessionMissing('logbook_access');
    }

    public function test_public_status_lookup_replaces_previous_record_access(): void
    {
        $entry = LogbookEntry::query()
            ->whereNull('archived_at')
            ->whereHas('client')
            ->with('client')
            ->firstOrFail();

        $response = $this->withSession([
            'logbook_access' => ['OLD-REFERENCE' => true],
        ])->post(route('status.lookup'), [
            'reference_number' => $entry->reference_number,
            'last_name' => $entry->client->last_name,
        ]);

        $response->assertRedirect(route('register.show', $entry->reference_number));
        $response->assertSessionHas('logbook_access', [$entry->reference_number => true]);
    }
}
