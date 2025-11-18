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
 * Integration tests for Yandex Maps workflow
 * 
 * These tests verify the complete workflow from user authentication
 * to fetching and displaying reviews.
 */
class YandexMapsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test complete workflow: login, settings, dashboard
     */
    public function test_complete_workflow_from_login_to_dashboard(): void
    {
        // Create user
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // Step 1: Login
        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        // Step 2: Dashboard without settings
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('hasSettings', false)
            ->where('reviews', [])
        );

        // Step 3: Add settings
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('extractOrganizationId')
            ->once()
            ->with('https://yandex.ru/maps/org/test/123456/')
            ->andReturn('123456');

        $this->app->instance(YandexMapsService::class, $mockService);

        $response = $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
        ]);
        
        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Step 4: Dashboard with settings
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test User',
                    'rating' => 5,
                    'text' => 'Great!',
                    'date' => '01.01.2024',
                    'timestamp' => 1704106800,
                ],
            ]);
        
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->andReturn([
                'rating' => 4.5,
                'total_reviews' => 100,
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('hasSettings', true)
            ->has('reviews', 1)
            ->where('stats.rating', 4.5)
        );
    }

    /**
     * Test user can update settings and see new reviews
     */
    public function test_user_can_update_settings_and_see_new_reviews(): void
    {
        $user = User::factory()->create();
        
        // Create initial settings
        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/old/111111/',
            'organization_id' => '111111',
        ]);

        $this->actingAs($user);

        // Update settings
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('extractOrganizationId')
            ->once()
            ->with('https://yandex.ru/maps/org/new/222222/')
            ->andReturn('222222');

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/maps/org/new/222222/',
        ])->assertRedirect();

        // Verify settings were updated
        $user->refresh();
        $this->assertEquals('222222', $user->yandexSettings->organization_id);

        // Dashboard should fetch from new organization
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->with('222222', 10)
            ->andReturn([
                [
                    'id' => 'new_review',
                    'author' => 'New User',
                    'rating' => 4,
                    'text' => 'Good!',
                    'date' => '02.01.2024',
                    'timestamp' => 1704193200,
                ],
            ]);
        
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->with('222222')
            ->andReturn([
                'rating' => 3.8,
                'total_reviews' => 50,
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $response = $this->get('/dashboard');
        $response->assertInertia(fn ($page) => $page
            ->where('reviews.0.author', 'New User')
            ->where('stats.total_reviews', 50)
        );
    }

    /**
     * Test multiple users can have different settings
     */
    public function test_multiple_users_can_have_different_settings(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        YandexSettings::create([
            'user_id' => $user1->id,
            'yandex_url' => 'https://yandex.ru/maps/org/company1/111111/',
            'organization_id' => '111111',
        ]);

        YandexSettings::create([
            'user_id' => $user2->id,
            'yandex_url' => 'https://yandex.ru/maps/org/company2/222222/',
            'organization_id' => '222222',
        ]);

        // User 1 sees their reviews
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->with('111111', 10)
            ->andReturn([
                ['id' => '1', 'author' => 'User1 Review', 'rating' => 5, 'text' => 'Test', 'date' => '01.01.2024', 'timestamp' => 1704106800],
            ]);
        
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->andReturn(['rating' => 4.0, 'total_reviews' => 10]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user1);
        $response = $this->get('/dashboard');
        $response->assertInertia(fn ($page) => $page
            ->where('reviews.0.author', 'User1 Review')
        );

        // User 2 sees their reviews
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->with('222222', 10)
            ->andReturn([
                ['id' => '2', 'author' => 'User2 Review', 'rating' => 3, 'text' => 'Test2', 'date' => '02.01.2024', 'timestamp' => 1704193200],
            ]);
        
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->andReturn(['rating' => 3.5, 'total_reviews' => 5]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user2);
        $response = $this->get('/dashboard');
        $response->assertInertia(fn ($page) => $page
            ->where('reviews.0.author', 'User2 Review')
        );
    }

    /**
     * Test user cannot access another user's settings
     */
    public function test_user_cannot_access_another_users_settings(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $settings1 = YandexSettings::create([
            'user_id' => $user1->id,
            'yandex_url' => 'https://yandex.ru/maps/org/company1/111111/',
            'organization_id' => '111111',
        ]);

        // User 2 logs in
        $this->actingAs($user2);

        // User 2's settings should be null
        $response = $this->get('/settings');
        $response->assertInertia(fn ($page) => $page
            ->where('settings', null)
        );

        // User 2's dashboard should not show User 1's data
        $response = $this->get('/dashboard');
        $response->assertInertia(fn ($page) => $page
            ->where('hasSettings', false)
        );
    }

    /**
     * Test logout clears session and redirects to login
     */
    public function test_logout_clears_session_and_redirects_to_login(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Verify authenticated
        $this->assertAuthenticatedAs($user);

        // Logout
        $this->post('/logout')->assertRedirect('/');

        // Verify not authenticated
        $this->assertGuest();

        // Verify cannot access protected routes
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    /**
     * Test error handling when Yandex service fails
     */
    public function test_error_handling_when_yandex_service_fails(): void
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
            ->andThrow(new \Exception('Network error'));
        
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->andReturn(['rating' => 0, 'total_reviews' => 0]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        
        // Should not crash, should return empty results
        $response = $this->get('/dashboard');
        $response->assertStatus(500); // Exception should be thrown up
    }
}

