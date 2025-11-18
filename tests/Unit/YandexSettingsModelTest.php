<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Models\YandexSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit tests for YandexSettings model
 */
class YandexSettingsModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test yandex settings can be created
     */
    public function test_yandex_settings_can_be_created(): void
    {
        $user = User::factory()->create();
        
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $this->assertInstanceOf(YandexSettings::class, $settings);
        $this->assertEquals($user->id, $settings->user_id);
        $this->assertEquals('https://yandex.ru/maps/org/test/123456/', $settings->yandex_url);
        $this->assertEquals('123456', $settings->organization_id);
    }

    /**
     * Test settings has fillable attributes
     */
    public function test_settings_has_fillable_attributes(): void
    {
        $settings = new YandexSettings();
        
        $fillable = $settings->getFillable();
        
        $this->assertContains('user_id', $fillable);
        $this->assertContains('yandex_url', $fillable);
        $this->assertContains('organization_id', $fillable);
    }

    /**
     * Test settings belongs to user
     */
    public function test_settings_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $this->assertInstanceOf(User::class, $settings->user);
        $this->assertEquals($user->id, $settings->user->id);
    }

    /**
     * Test settings can be updated
     */
    public function test_settings_can_be_updated(): void
    {
        $user = User::factory()->create();
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $settings->update([
            'yandex_url' => 'https://yandex.ru/maps/org/new/789012/',
            'organization_id' => '789012',
        ]);

        $this->assertEquals('https://yandex.ru/maps/org/new/789012/', $settings->yandex_url);
        $this->assertEquals('789012', $settings->organization_id);
    }

    /**
     * Test only one settings per user
     */
    public function test_only_one_settings_per_user(): void
    {
        $user = User::factory()->create();
        
        YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        // Attempt to create second settings should replace the first
        YandexSettings::updateOrCreate(
            ['user_id' => $user->id],
            [
                'yandex_url' => 'https://yandex.ru/maps/org/new/789012/',
                'organization_id' => '789012',
            ]
        );

        $this->assertEquals(1, YandexSettings::where('user_id', $user->id)->count());
        $settings = $user->yandexSettings;
        $this->assertEquals('https://yandex.ru/maps/org/new/789012/', $settings->yandex_url);
    }

    /**
     * Test settings can be deleted
     */
    public function test_settings_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $settingsId = $settings->id;
        $settings->delete();

        $this->assertNull(YandexSettings::find($settingsId));
    }

    /**
     * Test settings has timestamps
     */
    public function test_settings_has_timestamps(): void
    {
        $user = User::factory()->create();
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $this->assertNotNull($settings->created_at);
        $this->assertNotNull($settings->updated_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $settings->created_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $settings->updated_at);
    }
}
