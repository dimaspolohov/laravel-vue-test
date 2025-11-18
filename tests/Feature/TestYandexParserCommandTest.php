<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\YandexMapsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * Feature tests for TestYandexParser console command
 */
class TestYandexParserCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * Test command executes successfully with valid organization ID
     */
    public function test_command_executes_successfully_with_valid_organization_id(): void
    {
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

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', ['organizationId' => '123456'])
            ->expectsOutput('Testing Yandex Maps Parser')
            ->expectsOutput('Organization ID: 123456')
            ->expectsOutput('✓ Successfully fetched 1 reviews:')
            ->assertExitCode(0);
    }

    /**
     * Test command returns error when no reviews found
     */
    public function test_command_returns_error_when_no_reviews_found(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', ['organizationId' => '999999'])
            ->expectsOutput('✗ No reviews found!')
            ->assertExitCode(1);
    }

    /**
     * Test command with custom limit
     */
    public function test_command_with_custom_limit(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->with('123456', 5)
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test User',
                    'rating' => 5,
                    'text' => 'Great!',
                    'date' => '01.01.2024 12:00',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', [
            'organizationId' => '123456',
            '--limit' => 5,
        ])
            ->expectsOutput('Review limit: 5')
            ->assertExitCode(0);
    }

    /**
     * Test command with stats option
     */
    public function test_command_with_stats_option(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->with('123456')
            ->andReturn([
                'rating' => 4.5,
                'total_reviews' => 100,
            ]);

        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test',
                    'rating' => 5,
                    'text' => 'Great!',
                    'date' => '01.01.2024',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', [
            'organizationId' => '123456',
            '--stats' => true,
        ])
            ->expectsOutput('Fetching organization statistics...')
            ->expectsOutput('✓ Successfully fetched stats:')
            ->assertExitCode(0);
    }

    /**
     * Test command with debug option
     */
    public function test_command_with_debug_option(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'abc123',
                    'author' => 'Test User',
                    'rating' => 5,
                    'text' => 'Great!',
                    'date' => '01.01.2024',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', [
            'organizationId' => '123456',
            '--debug' => true,
        ])
            ->expectsOutput('Debug mode: ON')
            ->assertExitCode(0);
    }

    /**
     * Test command with save-html option
     */
    public function test_command_with_save_html_option(): void
    {
        Storage::fake('local');

        Http::fake([
            'yandex.ru/*' => Http::response('<html><body>Test HTML</body></html>', 200),
        ]);

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test',
                    'rating' => 5,
                    'text' => 'Great!',
                    'date' => '01.01.2024',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', [
            'organizationId' => '123456',
            '--save-html' => true,
        ])
            ->expectsOutput('Fetching HTML...')
            ->assertExitCode(0);
    }

    /**
     * Test command displays review details correctly
     */
    public function test_command_displays_review_details_correctly(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'John Doe',
                    'rating' => 5,
                    'text' => 'Excellent service!',
                    'date' => '15.01.2024 10:30',
                    'timestamp' => 1705314600,
                ],
                [
                    'id' => 'review2',
                    'author' => 'Jane Smith',
                    'rating' => 4,
                    'text' => 'Good place',
                    'date' => '14.01.2024 15:20',
                    'timestamp' => 1705247200,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', ['organizationId' => '123456'])
            ->expectsOutput('✓ Successfully fetched 2 reviews:')
            ->expectsOutput('Author: John Doe')
            ->expectsOutput('Author: Jane Smith')
            ->assertExitCode(0);
    }

    /**
     * Test command displays warning for review without text
     */
    public function test_command_displays_warning_for_review_without_text(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test User',
                    'rating' => 5,
                    'text' => '',
                    'date' => '01.01.2024 12:00',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', ['organizationId' => '123456'])
            ->expectsOutput('⚠ No text found for this review')
            ->assertExitCode(0);
    }

    /**
     * Test command truncates long review text
     */
    public function test_command_truncates_long_review_text(): void
    {
        $longText = str_repeat('This is a very long review text. ', 50); // Over 200 chars

        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test User',
                    'rating' => 5,
                    'text' => $longText,
                    'date' => '01.01.2024 12:00',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $output = $this->artisan('yandex:test-parser', ['organizationId' => '123456']);
        
        $output->expectsOutputToContain('...');
        $output->assertExitCode(0);
    }

    /**
     * Test command handles stats fetch failure
     */
    public function test_command_handles_stats_fetch_failure(): void
    {
        $mockService = Mockery::mock(YandexMapsService::class);
        $mockService->shouldReceive('getOrganizationStats')
            ->once()
            ->andReturn([
                'rating' => 0,
                'total_reviews' => 0,
            ]);

        $mockService->shouldReceive('fetchReviews')
            ->once()
            ->andReturn([
                [
                    'id' => 'review1',
                    'author' => 'Test',
                    'rating' => 5,
                    'text' => 'Great!',
                    'date' => '01.01.2024',
                    'timestamp' => 1704106800,
                ],
            ]);

        $this->app->instance(YandexMapsService::class, $mockService);

        $this->artisan('yandex:test-parser', [
            'organizationId' => '123456',
            '--stats' => true,
        ])
            ->expectsOutput('✗ Failed to fetch stats or no data available')
            ->assertExitCode(0);
    }
}

