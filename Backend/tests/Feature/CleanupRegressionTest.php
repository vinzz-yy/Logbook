<?php

namespace Tests\Feature;

use App\Http\Controllers\SystemSettingController;
use App\Models\Client;
use App\Models\LogbookEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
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
        \Illuminate\Support\Facades\DB::table('clients')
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
}
