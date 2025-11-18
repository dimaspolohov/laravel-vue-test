<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\YandexMapsService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Test cases for Yandex Maps Parser
 * 
 * These tests verify that the parser can correctly:
 * - Extract organization ID from URLs
 * - Fetch reviews from Yandex Maps
 * - Extract organization statistics
 * 
 * Note: These tests make real HTTP requests to Yandex Maps
 */
class YandexMapsParserTest extends TestCase
{
    private YandexMapsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new YandexMapsService();
    }

    /**
     * Test extracting organization ID from URL
     */
    public function test_extract_organization_id_from_url(): void
    {
        $url = 'https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/';
        $organizationId = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1010501395', $organizationId);
    }

    /**
     * Test extracting organization ID from URL without reviews path
     */
    public function test_extract_organization_id_from_url_without_reviews(): void
    {
        $url = 'https://yandex.ru/maps/org/company_name/1234567890/';
        $organizationId = $this->service->extractOrganizationId($url);
        
        $this->assertEquals('1234567890', $organizationId);
    }

    /**
     * Test invalid URL returns null
     */
    public function test_extract_organization_id_from_invalid_url(): void
    {
        $url = 'https://yandex.ru/maps/';
        $organizationId = $this->service->extractOrganizationId($url);
        
        $this->assertNull($organizationId);
    }

    /**
     * Test fetching reviews from a real organization
     * 
     * Note: This test makes a real HTTP request and may be slow.
     * It's marked as incomplete by default to avoid running in CI.
     * Remove the markTestIncomplete line to run this test.
     */
    public function test_fetch_reviews_from_real_organization(): void
    {
        $this->markTestIncomplete(
            'This test requires a valid organization ID and makes real HTTP requests. ' .
            'Uncomment and provide a real ID to test.'
        );

        // Example: Replace with a real organization ID
        // $organizationId = '1010501395';
        // $reviews = $this->service->fetchReviews($organizationId, 5);
        // 
        // $this->assertIsArray($reviews);
        // 
        // if (count($reviews) > 0) {
        //     $firstReview = $reviews[0];
        //     
        //     // Check review structure
        //     $this->assertArrayHasKey('author', $firstReview);
        //     $this->assertArrayHasKey('rating', $firstReview);
        //     $this->assertArrayHasKey('text', $firstReview);
        //     $this->assertArrayHasKey('date', $firstReview);
        //     $this->assertArrayHasKey('timestamp', $firstReview);
        //     
        //     // Check data types
        //     $this->assertIsString($firstReview['author']);
        //     $this->assertIsInt($firstReview['rating']);
        //     $this->assertIsString($firstReview['text']);
        //     $this->assertIsString($firstReview['date']);
        //     $this->assertIsInt($firstReview['timestamp']);
        //     
        //     // Check rating range
        //     $this->assertGreaterThanOrEqual(0, $firstReview['rating']);
        //     $this->assertLessThanOrEqual(5, $firstReview['rating']);
        //     
        //     Log::info('Successfully fetched and validated review', $firstReview);
        // }
    }

    /**
     * Test fetching organization stats
     * 
     * Note: This test makes a real HTTP request and may be slow.
     * It's marked as incomplete by default to avoid running in CI.
     * Remove the markTestIncomplete line to run this test.
     */
    public function test_get_organization_stats(): void
    {
        $this->markTestIncomplete(
            'This test requires a valid organization ID and makes real HTTP requests. ' .
            'Uncomment and provide a real ID to test.'
        );

        // Example: Replace with a real organization ID
        // $organizationId = '1010501395';
        // $stats = $this->service->getOrganizationStats($organizationId);
        // 
        // $this->assertIsArray($stats);
        // $this->assertArrayHasKey('rating', $stats);
        // $this->assertArrayHasKey('total_reviews', $stats);
        // 
        // $this->assertIsFloat($stats['rating']);
        // $this->assertIsInt($stats['total_reviews']);
        // 
        // // Rating should be between 0 and 5
        // $this->assertGreaterThanOrEqual(0, $stats['rating']);
        // $this->assertLessThanOrEqual(5, $stats['rating']);
        // 
        // // Total reviews should be non-negative
        // $this->assertGreaterThanOrEqual(0, $stats['total_reviews']);
        // 
        // Log::info('Successfully fetched organization stats', $stats);
    }
}

