<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\YandexSettings;
use App\Services\YandexMapsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Feature tests for DashboardController
 */
class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test dashboard is accessible for authenticated users
     */
    public function test_dashboard_is_accessible_for_authenticated_users(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
    }

    /**
     * Test dashboard redirects guests to login
     */
    public function test_dashboard_redirects_guests_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    /**
     * Test dashboard without settings shows empty data
     */
    public function test_dashboard_without_settings_shows_empty_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('reviews')
            ->has('stats')
            ->where('hasSettings', false)
            ->where('reviews', [])
            ->where('stats', ['rating' => 0, 'total_reviews' => 0])
        );
    }

    /**
     * Test dashboard with settings fetches reviews
     */
    public function test_dashboard_with_settings_fetches_reviews(): void
    {
        $user = User::factory()->create();
        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->with('123456', 10)
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test User',
                    'rating' => 5,
                    'text' => 'Great place!',
                    'date' => '01.01.2024 12:00',
                    'timestamp' => 1704106800,
                ],
            ]);

        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->with('123456')
            ->andReturn([
                'rating' => 4.5,
                'total_reviews' => 100,
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('reviews', 1)
            ->has('stats')
            ->where('hasSettings', true)
            ->where('stats.rating', 4.5)
            ->where('stats.total_reviews', 100)
        );
    }

    /**
     * Test dashboard handles service errors gracefully
     */
    public function test_dashboard_handles_service_errors_gracefully(): void
    {
        $user = User::factory()->create();
        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([]);

        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->andReturn([
                'rating' => 0,
                'total_reviews' => 0,
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('reviews', [])
            ->where('stats', ['rating' => 0, 'total_reviews' => 0])
        );
    }

    /**
     * Test dashboard with null settings shows hasSettings as false
     */
    public function test_dashboard_with_null_settings_shows_has_settings_as_false(): void
    {
        $user = User::factory()->create();
        
        $this->actingAs($user);
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('hasSettings', false)
        );
    }

    /**
     * Test dashboard with settings but null URL shows hasSettings as false
     */
    public function test_dashboard_with_settings_but_null_url_shows_has_settings_as_false(): void
    {
        $user = User::factory()->create();
        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => null,
            'organization_id' => null,
        ]);

        $this->actingAs($user);
        $response = $this->get('/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('hasSettings', false)
            ->where('reviews', [])
        );
    }
}

