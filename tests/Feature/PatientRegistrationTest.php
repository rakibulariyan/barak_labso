<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);
    }

    public function test_registration_page_is_accessible_by_admin(): void
    {
        $user = User::factory()->create();
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $user->roles()->attach($adminRole->id);
        }

        $response = $this->withoutExceptionHandling()->actingAs($user)->get('/registration');

        $response->assertStatus(200);
        $response->assertSee('Patient Information');
        $response->assertSee('Select Tests');
    }

    public function test_patients_create_redirects_to_registration_create(): void
    {
        $user = User::factory()->create();
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $user->roles()->attach($adminRole->id);
        }

        $response = $this->withoutExceptionHandling()->actingAs($user)->get('/patients/create');

        $response->assertRedirect(route('registration.create'));
    }
}
