<?php

namespace Tests\Feature;

use App\Models\County;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function completeUser(): User
    {
        $university = University::create([
            'name' => 'University of Nairobi',
            'short_name' => 'UoN',
            'slug' => 'uon-'.fake()->unique()->numberBetween(100, 999),
            'type' => 'university',
        ]);
        $county = County::firstOrCreate(['name' => 'Nairobi'], ['code' => 47]);

        return User::factory()->create([
            'username' => 'user_'.fake()->unique()->numberBetween(10000, 99999),
            'university_id' => $university->id,
            'county_id' => $county->id,
            'course' => 'BSc Computer Science',
            'year_of_study' => 1,
            'profile_visibility' => 'public',
        ]);
    }

    /** @return array<string, mixed> */
    private function profilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'university_id' => $user->university_id,
            'county_id' => $user->county_id,
            'course' => $user->course,
            'year_of_study' => $user->year_of_study,
            'profile_visibility' => $user->profile_visibility,
        ], $overrides);
    }

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = $this->completeUser();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', $this->profilePayload($user, [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = $this->completeUser();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', $this->profilePayload($user, [
                'name' => 'Test User',
            ]));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
