<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Models\YandexSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit tests for User model
 */
class UserModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user can be created with valid attributes
     */
    public function test_user_can_be_created(): void
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('John Doe', $user->name);
        $this->assertEquals('john@example.com', $user->email);
        $this->assertNotEquals('password123', $user->password); // Password should be hashed
    }

    /**
     * Test user has fillable attributes
     */
    public function test_user_has_fillable_attributes(): void
    {
        $user = new User();
        
        $fillable = $user->getFillable();
        
        $this->assertContains('name', $fillable);
        $this->assertContains('email', $fillable);
        $this->assertContains('password', $fillable);
    }

    /**
     * Test user has hidden attributes
     */
    public function test_user_has_hidden_attributes(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);
        
        $array = $user->toArray();
        
        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    /**
     * Test password is automatically hashed
     */
    public function test_password_is_automatically_hashed(): void
    {
        $user = User::factory()->create([
            'password' => 'plain-password',
        ]);

        $this->assertNotEquals('plain-password', $user->password);
        $this->assertTrue(strlen($user->password) > 50); // Hashed passwords are long
    }

    /**
     * Test user has one yandex settings relationship
     */
    public function test_user_has_one_yandex_settings(): void
    {
        $user = User::factory()->create();
        $settings = YandexSettings::create([
            'user_id' => $user->id,
            'yandex_url' => 'https://yandex.ru/maps/org/test/123456/',
            'organization_id' => '123456',
        ]);

        $this->assertInstanceOf(YandexSettings::class, $user->yandexSettings);
        $this->assertEquals($settings->id, $user->yandexSettings->id);
    }

    /**
     * Test user without settings returns null
     */
    public function test_user_without_settings_returns_null(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->yandexSettings);
    }

    /**
     * Test email_verified_at is cast to datetime
     */
    public function test_email_verified_at_is_cast_to_datetime(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $user->email_verified_at);
    }
}
