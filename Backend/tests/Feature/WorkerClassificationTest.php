<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\LogbookEntry;
use App\Models\VisitPurpose;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkerClassificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_land_based_and_sea_based_can_both_be_saved(): void
    {
        $purpose = VisitPurpose::create([
            'purpose_name' => 'Test purpose '.Str::random(10),
            'status' => true,
            'sort_order' => 99,
        ]);

        $response = $this->post(route('register.store'), [
            'first_name' => 'Worker',
            'middle_name' => '',
            'last_name' => 'Classified',
            'suffix' => '',
            'sex' => 'male',
            'age' => 35,
            'contact_number' => '0917 123 4567',
            'worker_types' => ['land_based', 'sea_based'],
            'visit_purpose_id' => $purpose->id,
            'office_section' => '',
            'other_purpose' => '',
            'visit_province' => 'La Union',
            'visit_municipality' => 'Bauang',
            'visit_barangay' => 'Poblacion',
            'privacy' => '1',
        ]);

        $entry = LogbookEntry::with('client')
            ->whereHas('client', function ($query) {
                $query->where('first_name', 'Worker')->where('last_name', 'Classified');
            })
            ->firstOrFail();

        $response->assertRedirect(route('register.show', $entry->reference_number));
        $this->assertSame(['land_based', 'sea_based'], $entry->client->worker_types);
        $this->assertSame('Land-based, Sea-based', $entry->client->worker_type_label);
        $this->assertSame('09171234567', $entry->client->contact_number);
        $this->assertSame(now()->toDateString(), $entry->visit_date->toDateString());

        $this->get(route('register.show', $entry->reference_number))
            ->assertOk()
            ->assertSee('Land-based, Sea-based');
    }

    public function test_worker_classification_is_required(): void
    {
        $purpose = VisitPurpose::create([
            'purpose_name' => 'Test purpose '.Str::random(10),
            'status' => true,
            'sort_order' => 99,
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'first_name' => 'NoWorker',
            'last_name' => 'Validation',
            'sex' => 'female',
            'age' => 28,
            'contact_number' => '0917 111 2222',
            'visit_purpose_id' => $purpose->id,
            'visit_province' => 'La Union',
            'visit_municipality' => 'San Fernando City',
            'visit_barangay' => 'Catbangen',
            'privacy' => '1',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('worker_types');
        $this->assertFalse(
            Client::where('first_name', 'NoWorker')->where('last_name', 'Validation')->exists()
        );
    }

    public function test_contact_number_must_contain_digits(): void
    {
        $purpose = VisitPurpose::create([
            'purpose_name' => 'Test purpose '.Str::random(10),
            'status' => true,
            'sort_order' => 99,
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'first_name' => 'BadContact',
            'last_name' => 'Validation',
            'sex' => 'male',
            'age' => 30,
            'contact_number' => '-------',
            'worker_types' => ['land_based'],
            'visit_purpose_id' => $purpose->id,
            'visit_province' => 'La Union',
            'visit_municipality' => 'Bauang',
            'visit_barangay' => 'Poblacion',
            'privacy' => '1',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('contact_number');
        $this->assertFalse(
            Client::where('first_name', 'BadContact')->where('last_name', 'Validation')->exists()
        );
    }
}
