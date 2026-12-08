<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleMobileAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_callback_deep_links_when_browser_session_is_already_signed_in(): void
    {
        $user = User::factory()->create(['university_id' => null]);

        $response = $this->actingAs($user)
            ->withSession([
                'oauth_mobile' => true,
                'oauth_return' => 'unilife://auth',
                'oauth_next' => '/events',
            ])
            ->get(route('auth.google.callback'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('unilife://auth?token=', $location);
        $this->assertStringContainsString('&new=1', $location);
        $this->assertStringNotContainsString('/events', $location);
    }

    public function test_mobile_start_deep_links_when_browser_session_is_already_signed_in(): void
    {
        $user = User::factory()->create(['university_id' => null]);

        $response = $this->actingAs($user)
            ->get('/auth/google?mobile=1&return='.urlencode('unilife://auth'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('unilife://auth?token=', $location);
        $this->assertStringContainsString('&new=1', $location);
        $this->assertStringNotContainsString('/events', $location);
    }
}
