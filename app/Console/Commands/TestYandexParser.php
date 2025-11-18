<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\YandexMapsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Test Yandex Maps Parser Command
 * 
 * This command allows quick testing of the Yandex Maps parser from the console.
 * 
 * Usage:
 * php artisan yandex:test-parser {organizationId} {--limit=10}
 * 
 * Example:
 * php artisan yandex:test-parser 1010501395 --limit=5
 */
class TestYandexParser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'yandex:test-parser 
                            {organizationId : The Yandex Maps organization ID} 
                            {--limit=10 : Number of reviews to fetch}
                            {--stats : Also fetch organization statistics}
                            {--debug : Show detailed debug information}
                            {--save-html : Save fetched HTML to file for inspection}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the Yandex Maps reviews parser';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $organizationId = $this->argument('organizationId');
        $limit = (int) $this->option('limit');
        $fetchStats = $this->option('stats');
        $debug = $this->option('debug');
        $saveHtml = $this->option('save-html');

        $this->info("Testing Yandex Maps Parser");
        $this->info("Organization ID: {$organizationId}");
        $this->info("Review limit: {$limit}");
        if ($debug) {
            $this->info("Debug mode: ON");
        }
        if ($saveHtml) {
            $this->info("Will save HTML to: storage/app/yandex_debug.html");
        }
        $this->newLine();

        $service = new YandexMapsService();

        // Save HTML for debugging if requested
        if ($saveHtml) {
            $this->info("Fetching HTML...");
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ])
                ->get("https://yandex.ru/maps/org/{$organizationId}/reviews/");
            
            if ($response->successful()) {
                $html = $response->body();
                file_put_contents(storage_path('app/yandex_debug.html'), $html);
                $this->info("✓ HTML saved to: storage/app/yandex_debug.html");
                $this->info("HTML size: " . strlen($html) . " bytes");
            } else {
                $this->error("Failed to fetch HTML");
            }
            $this->newLine();
        }

        // Fetch organization stats if requested OR always if limit is small
        if ($fetchStats || $limit <= 5) {
            $this->info("Fetching organization statistics...");
            $stats = $service->getOrganizationStats($organizationId);
            
            if ($stats['rating'] > 0 || $stats['total_reviews'] > 0) {
                $this->info("✓ Successfully fetched stats:");
                $this->line("  Rating: {$stats['rating']}");
                $this->line("  Total Reviews: {$stats['total_reviews']}");
            } else {
                $this->error("✗ Failed to fetch stats or no data available");
                $this->warn("Check logs at storage/logs/laravel.log for details");
            }
            
            $this->newLine();
        }

        // Fetch reviews
        $this->info("Fetching reviews (this may take a moment)...");
        $reviews = $service->fetchReviews($organizationId, $limit);

        if (empty($reviews)) {
            $this->error("✗ No reviews found!");
            $this->warn("Possible reasons:");
            $this->line("  - Invalid organization ID");
            $this->line("  - Organization has no reviews");
            $this->line("  - Yandex Maps structure changed");
            $this->line("  - Network error");
            $this->newLine();
            $this->info("Check logs at storage/logs/laravel.log for details");
            return 1;
        }

        $this->info("✓ Successfully fetched " . count($reviews) . " reviews:");
        $this->newLine();

        // Display reviews
        foreach ($reviews as $index => $review) {
            $reviewNumber = $index + 1;
            $stars = str_repeat('⭐', $review['rating']);
            
            $this->line("Review #{$reviewNumber}");
            $this->line("Author: {$review['author']}");
            $this->line("Rating: {$stars} ({$review['rating']}/5)");
            $this->line("Date: {$review['date']}");
            
            if ($debug) {
                $this->line("Timestamp: {$review['timestamp']}");
                $this->line("ID: {$review['id']}");
            }
            
            if (!empty($review['text'])) {
                $text = strlen($review['text']) > 200 
                    ? substr($review['text'], 0, 200) . '...' 
                    : $review['text'];
                $this->line("Text: {$text}");
            } else {
                $this->warn("⚠ No text found for this review");
            }
            
            $this->newLine();
        }

        $this->info("Test completed successfully!");
        return 0;
    }
}

