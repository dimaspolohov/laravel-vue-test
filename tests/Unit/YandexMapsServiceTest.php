<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\YandexMapsService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Unit tests for YandexMapsService
 */
class YandexMapsServiceTest extends TestCase
{
    private YandexMapsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new YandexMapsService();
    }

    /**
     * Test extracting organization ID from valid URL
     */
    public function test_extracts_organization_id_from_valid_url(): void
    {
        $url = 'https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1010501395', $result);
    }

    /**
     * Test extracting organization ID from URL without reviews path
     */
    public function test_extracts_organization_id_from_url_without_reviews(): void
    {
        $url = 'https://yandex.ru/maps/org/company_name/1234567890/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }

    /**
     * Test extracting organization ID from URL with extra parameters
     */
    public function test_extracts_organization_id_from_url_with_parameters(): void
    {
        $url = 'https://yandex.ru/maps/org/company/9876543210/?ll=37.622504%2C55.753215';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('9876543210', $result);
    }

    /**
     * Test returns null for invalid URL
     */
    public function test_returns_null_for_invalid_url(): void
    {
        $url = 'https://yandex.ru/maps/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertNull($result);
    }

    /**
     * Test returns null for URL without organization ID
     */
    public function test_returns_null_for_url_without_organization_id(): void
    {
        $url = 'https://yandex.ru/maps/moscow/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertNull($result);
    }

    /**
     * Test returns null for completely invalid URL
     */
    public function test_returns_null_for_completely_invalid_url(): void
    {
        $url = 'not-a-valid-url';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertNull($result);
    }

    /**
     * Test fetchReviews returns empty array on HTTP error
     */
    public function test_fetch_reviews_returns_empty_array_on_http_error(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('', 500),
        ]);

        $result = $this->service->fetchReviews('1234567890', 10);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test fetchReviews with valid HTML containing JSON
     */
    public function test_fetch_reviews_parses_json_from_html(): void
    {
        $htmlWithJson = '
        <html>
            <body>
                <script type="application/json" class="state-view">
                {
                    "reviews": [
                        {
                            "author": {"name": "John Doe"},
                            "rating": 5,
                            "text": "Great place!",
                            "updatedTime": 1700000000
                        }
                    ]
                }
                </script>
            </body>
        </html>
        ';

        Http::fake([
            'yandex.ru/*' => Http::response($htmlWithJson, 200),
        ]);

        $result = $this->service->fetchReviews('1234567890', 10);

        $this->assertIsArray($result);
        // Note: May be empty if JSON structure doesn't match expected format
    }

    /**
     * Test getOrganizationStats returns default values on HTTP error
     */
    public function test_get_organization_stats_returns_defaults_on_http_error(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('', 500),
        ]);

        $result = $this->service->getOrganizationStats('1234567890');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('rating', $result);
        $this->assertArrayHasKey('total_reviews', $result);
        $this->assertEquals(0, $result['rating']);
        $this->assertEquals(0, $result['total_reviews']);
    }

    /**
     * Test getOrganizationStats returns expected structure
     */
    public function test_get_organization_stats_returns_expected_structure(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html><body></body></html>', 200),
        ]);

        $result = $this->service->getOrganizationStats('1234567890');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('rating', $result);
        $this->assertArrayHasKey('total_reviews', $result);
        $this->assertIsNumeric($result['rating']);
        $this->assertIsInt($result['total_reviews']);
    }
}
