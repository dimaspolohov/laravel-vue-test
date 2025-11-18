<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\YandexMapsService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Edge case tests for YandexMapsService
 * 
 * Tests unusual scenarios and boundary conditions
 */
class YandexMapsServiceEdgeCasesTest extends TestCase
{
    private YandexMapsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new YandexMapsService();
    }

    /**
     * Test extracting organization ID from URL with query parameters
     */
    public function test_extract_organization_id_with_query_parameters(): void
    {
        $url = 'https://yandex.ru/maps/org/company/1234567890/?ll=37.622504%2C55.753215&z=17';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }

    /**
     * Test extracting organization ID from URL with fragment
     */
    public function test_extract_organization_id_with_fragment(): void
    {
        $url = 'https://yandex.ru/maps/org/company/1234567890/#section';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }

    /**
     * Test extracting organization ID from URL with trailing slash
     */
    public function test_extract_organization_id_with_trailing_slash(): void
    {
        $url = 'https://yandex.ru/maps/org/company/1234567890/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }

    /**
     * Test extracting organization ID from URL without trailing slash
     */
    public function test_extract_organization_id_without_trailing_slash(): void
    {
        $url = 'https://yandex.ru/maps/org/company/1234567890';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }

    /**
     * Test returns null for empty string
     */
    public function test_returns_null_for_empty_string(): void
    {
        $result = $this->service->extractOrganizationId('');
        
        $this->assertNull($result);
    }

    /**
     * Test returns null for non-Yandex URL
     */
    public function test_returns_null_for_non_yandex_url(): void
    {
        $url = 'https://google.com/maps/place/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertNull($result);
    }

    /**
     * Test returns null for malformed Yandex URL
     */
    public function test_returns_null_for_malformed_yandex_url(): void
    {
        $url = 'https://yandex.ru/maps/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertNull($result);
    }

    /**
     * Test extracting very long organization ID
     */
    public function test_extract_very_long_organization_id(): void
    {
        $url = 'https://yandex.ru/maps/org/company/12345678901234567890/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('12345678901234567890', $result);
    }

    /**
     * Test fetch reviews with limit 0
     */
    public function test_fetch_reviews_with_limit_zero(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html><body></body></html>', 200),
        ]);

        $result = $this->service->fetchReviews('123456', 0);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test fetch reviews with negative limit (should be treated as 0)
     */
    public function test_fetch_reviews_with_negative_limit(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html><body></body></html>', 200),
        ]);

        $result = $this->service->fetchReviews('123456', -1);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test fetch reviews with very large limit
     */
    public function test_fetch_reviews_with_very_large_limit(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html><body></body></html>', 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10000);

        $this->assertIsArray($result);
    }

    /**
     * Test fetch reviews handles empty HTML
     */
    public function test_fetch_reviews_handles_empty_html(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('', 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test fetch reviews handles malformed HTML
     */
    public function test_fetch_reviews_handles_malformed_html(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html><body><div>', 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
    }

    /**
     * Test fetch reviews handles HTML with no review elements
     */
    public function test_fetch_reviews_handles_html_with_no_review_elements(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html><body><h1>No reviews</h1></body></html>', 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test fetch reviews handles timeout
     */
    public function test_fetch_reviews_handles_timeout(): void
    {
        Http::fake([
            'yandex.ru/*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Timeout');
            },
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test get organization stats handles 404 error
     */
    public function test_get_organization_stats_handles_404_error(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('Not Found', 404),
        ]);

        $result = $this->service->getOrganizationStats('999999');

        $this->assertIsArray($result);
        $this->assertEquals(0, $result['rating']);
        $this->assertEquals(0, $result['total_reviews']);
    }

    /**
     * Test get organization stats handles 500 error
     */
    public function test_get_organization_stats_handles_500_error(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('Server Error', 500),
        ]);

        $result = $this->service->getOrganizationStats('123456');

        $this->assertIsArray($result);
        $this->assertEquals(0, $result['rating']);
        $this->assertEquals(0, $result['total_reviews']);
    }

    /**
     * Test get organization stats with empty organization ID
     */
    public function test_get_organization_stats_with_empty_organization_id(): void
    {
        Http::fake([
            'yandex.ru/*' => Http::response('<html></html>', 200),
        ]);

        $result = $this->service->getOrganizationStats('');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('rating', $result);
        $this->assertArrayHasKey('total_reviews', $result);
    }

    /**
     * Test fetch reviews handles JSON with invalid structure
     */
    public function test_fetch_reviews_handles_json_with_invalid_structure(): void
    {
        $htmlWithInvalidJson = '
        <html>
            <body>
                <script type="application/json" class="state-view">
                {
                    "invalid": "structure",
                    "no": "reviews"
                }
                </script>
            </body>
        </html>
        ';

        Http::fake([
            'yandex.ru/*' => Http::response($htmlWithInvalidJson, 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
    }

    /**
     * Test fetch reviews handles JSON with null values
     */
    public function test_fetch_reviews_handles_json_with_null_values(): void
    {
        $htmlWithNullJson = '
        <html>
            <body>
                <script type="application/json" class="state-view">
                {
                    "reviews": [
                        {
                            "author": null,
                            "rating": null,
                            "text": null
                        }
                    ]
                }
                </script>
            </body>
        </html>
        ';

        Http::fake([
            'yandex.ru/*' => Http::response($htmlWithNullJson, 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
    }

    /**
     * Test fetch reviews handles mixed valid and invalid reviews
     */
    public function test_fetch_reviews_handles_mixed_valid_and_invalid_reviews(): void
    {
        $htmlWithMixedReviews = '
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
                        },
                        {
                            "invalid": "review"
                        },
                        {
                            "author": {"name": "Jane Smith"},
                            "rating": 4,
                            "text": "Good!",
                            "updatedTime": 1700000100
                        }
                    ]
                }
                </script>
            </body>
        </html>
        ';

        Http::fake([
            'yandex.ru/*' => Http::response($htmlWithMixedReviews, 200),
        ]);

        $result = $this->service->fetchReviews('123456', 10);

        $this->assertIsArray($result);
        // Should contain at least some valid reviews
    }

    /**
     * Test extracting organization ID from URL with unusual characters
     */
    public function test_extract_organization_id_from_url_with_unusual_characters(): void
    {
        $url = 'https://yandex.ru/maps/org/компания-название/1234567890/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }

    /**
     * Test extracting organization ID from URL with uppercase
     */
    public function test_extract_organization_id_from_url_with_uppercase(): void
    {
        $url = 'https://YANDEX.RU/maps/org/COMPANY/1234567890/';
        $result = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $result);
    }
}

