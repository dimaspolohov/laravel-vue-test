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
 * Feature tests for SettingsController
 */
class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test settings page is accessible for authenticated users
     */
    public function test_settings_page_is_accessible_for_authenticated_users(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/settings');

        $response->assertStatus(200);
    }

    /**
     * Test settings page redirects guests to login
     */
    public function test_settings_page_redirects_guests_to_login(): void
    {
        $response = $this->get('/settings');

        $response->assertRedirect('/login');
    }

    /**
     * Test settings page shows existing settings
     */
    public function test_settings_page_shows_existing_settings(): void
    {
        $user = User::factory()->create();
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $this->actingAs($user);
        $response = $this->get('/settings');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Settings')
            ->has('settings')
            ->where('settings.yandex_url', 'https://yandex.ru/maps/org/test/123456/')
            ->where('settings.organization_id', '123456')
        );
    }

    /**
     * Test settings page shows null when no settings exist
     */
    public function test_settings_page_shows_null_when_no_settings_exist(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $response = $this->get('/settings');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Settings')
            ->where('settings', null)
        );
    }

    /**
     * Test user can create settings with valid URL
     */
    public function test_user_can_create_settings_with_valid_url(): void
    {
        $user = User::factory()->create();

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('extractOrganizationId')
            ->once()
            ->with('https://yandex.ru/maps/org/test/123456/')
            ->andReturn('123456');

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        $response = $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Настройки успешно обновлены!');

        $this->assertDatabaseHas('yandex_settings', [
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);
    }

    /**
     * Test user can update existing settings
     */
    public function test_user_can_update_existing_settings(): void
    {
        $user = User::factory()->create();
        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/old/111111/',
            'organization_id' => '111111',
        ]);

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('extractOrganizationId')
            ->once()
            ->with('https://yandex.ru/maps/org/new/222222/')
            ->andReturn('222222');

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        $response = $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/maps/org/new/222222/',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Настройки успешно обновлены!');

        $this->assertDatabaseHas('yandex_settings', [
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/new/222222/',
            'organization_id' => '222222',
        ]);

        // Check that old settings were replaced, not duplicated
        $this->assertEquals(1, YandexSettings::where('user_id', $user->id)->count());
    }

    /**
     * Test settings update requires yandex_url
     */
    public function test_settings_update_requires_yandex_url(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/settings', []);

        $response->assertSessionHasErrors('yandex_url');
    }

    /**
     * Test settings update requires valid URL format
     */
    public function test_settings_update_requires_valid_url_format(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->post('/settings', [
            'yandex_url' => 'not-a-valid-url',
        ]);

        $response->assertSessionHasErrors('yandex_url');
    }

    /**
     * Test settings update fails with invalid Yandex Maps URL
     */
    public function test_settings_update_fails_with_invalid_yandex_maps_url(): void
    {
        $user = User::factory()->create();

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('extractOrganizationId')
            ->once()
            ->with('https://yandex.ru/invalid-url/')
            ->andReturn(null);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        $response = $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/invalid-url/',
        ]);

        $response->assertSessionHasErrors('yandex_url');
        $this->assertDatabaseMissing('yandex_settings', [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Test guest cannot update settings
     */
    public function test_guest_cannot_update_settings(): void
    {
        $response = $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
        ]);

        $response->assertRedirect('/login');
    }

    /**
     * Test settings update with URL containing reviews path
     */
    public function test_settings_update_with_url_containing_reviews_path(): void
    {
        $user = User::factory()->create();

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('extractOrganizationId')
            ->once()
            ->with('https://yandex.ru/maps/org/test/123456/reviews/')
            ->andReturn('123456');

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->actingAs($user);
        $response = $this->post('/settings', [
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/reviews/',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('yandex_settings', [
            'user_id' => $user->id,
            'organization_id' => '123456',
        ]);
    }
}

