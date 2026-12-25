<?php

namespace Tests\Feature\Auth;

use App\Models\County;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        $university = University::create([
            'name' => 'University of Nairobi',
            'short_name' => 'UoN',
            'slug' => 'uon',
            'type' => 'university',
        ]);
        $county = County::create(['name' => 'Nairobi', 'code' => 47]);

        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'university_id' => $university->id,
            'county_id' => $county->id,
            'course' => 'BSc Computer Science',
            'year_of_study' => 1,
            'terms' => 'on',
            'age_confirmation' => 'on',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->validPayload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('events.index', absolute: false));
    }

    public function test_registration_requires_age_confirmation(): void
    {
        $response = $this->post('/register', $this->validPayload(['age_confirmation' => null]));

        $response->assertSessionHasErrors('age_confirmation');
        $this->assertGuest();
    }

    public function test_registration_requires_terms_acceptance(): void
    {
        $response = $this->post('/register', $this->validPayload(['terms' => null]));

        $response->assertSessionHasErrors('terms');
        $this->assertGuest();
    }
}
