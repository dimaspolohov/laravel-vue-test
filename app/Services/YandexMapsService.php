<?php

declare(strict_types=1);

namespace App\Services;

use DOMAttr;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Exception;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Yandex Maps Reviews Parser Service
 * 
 * This service fetches reviews from Yandex Maps by parsing HTML pages.
 * It uses two approaches:
 * 1. DOM parsing with XPath selectors to extract reviews from HTML elements
 * 2. JSON extraction from embedded state-view script tags
 * 
 * Features:
 * - Fetches latest reviews sorted by time (newest first)
 * - Extracts organization stats (rating, review count)
 * - Multiple selector strategies for robust parsing
 * - Comprehensive error handling and logging
 * - No external dependencies (uses built-in PHP classes)
 * 
 * Inspired by: https://github.com/useless-apple/yandex_reviews-parser
 * 
 * @package App\Services
 */
class YandexMapsService
{
    private const YANDEX_MAPS_URL = 'https://yandex.ru/maps/org';
    private const CACHE_TTL = 300; // 5 minutes
    
    private CookieJar $cookieJar;

    /**
     * Constructor
     * Initializes cookie jar for session management
     */
    public function __construct()
    {
        $this->cookieJar = new CookieJar();
    }

    /**
     * Extract organization ID from Yandex Maps URL
     * URL format: https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/
     */
    public function extractOrganizationId(string $url): ?string
    {
        // Parse URL and extract organization ID
        if (preg_match('/\/org\/[^\/]+\/(\d+)/', $url, $matches)) {
            return $matches[1];
        }
        
        return null;
    }

    /**
     * Fetch reviews from Yandex Maps using HTML parsing
     */
    public function fetchReviews(string $organizationId, int $limit = 10): array
    {
        try {
            Log::info("Fetching reviews for organization: {$organizationId} using HTML parser");

            // Load organization reviews page
            $reviewsPageUrl = self::YANDEX_MAPS_URL . "/{$organizationId}/reviews/";
            Log::info("Loading reviews page: {$reviewsPageUrl}");
            
            $response = Http::withOptions([
                'cookies' => $this->cookieJar,
                'verify' => false,
            ])
            ->timeout(30)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
                'Accept-Encoding' => 'gzip, deflate, br',
                'Cache-Control' => 'max-age=0',
                'Sec-Ch-Ua' => '"Not A(Brand";v="99", "Google Chrome";v="120", "Chromium";v="120"',
                'Sec-Ch-Ua-Mobile' => '?0',
                'Sec-Ch-Ua-Platform' => '"Windows"',
                'Sec-Fetch-Dest' => 'document',
                'Sec-Fetch-Mode' => 'navigate',
                'Sec-Fetch-Site' => 'none',
                'Sec-Fetch-User' => '?1',
                'Upgrade-Insecure-Requests' => '1',
            ])
            ->get($reviewsPageUrl);
            
            if (!$response->successful()) {
                Log::error("Failed to load reviews page: HTTP {$response->status()}");
                return [];
            }

            $html = $response->body();
            Log::info("Reviews page loaded, HTML size: " . strlen($html) . " bytes");

            // Try JSON parsing first (more reliable)
            Log::info("Attempting JSON parsing from state-view...");
            $reviews = $this->parseReviewsFromJSON($html, $limit);
            
            // If JSON parsing failed, fallback to HTML DOM parsing
            if (empty($reviews)) {
                Log::warning("No reviews found in JSON, trying HTML DOM parsing...");
                $reviews = $this->parseReviewsFromHTML($html, $limit);
            }
            
            if (empty($reviews)) {
                Log::warning("No reviews found with any parsing method for organization: {$organizationId}");
            } else {
                Log::info("Successfully parsed " . count($reviews) . " reviews");
            }
            
            return $reviews;
            
        } catch (Exception $e) {
            Log::error('Failed to fetch Yandex reviews: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return [];
        }
    }

    /**
     * Parse reviews from HTML DOM structure
     */
    private function parseReviewsFromHTML(string $html, int $limit): array
    {
        $reviews = [];
        $seenHashes = []; // Track unique reviews to prevent duplicates
        
        try {
            // Suppress warnings from malformed HTML
            libxml_use_internal_errors(true);
            
            $dom = new DOMDocument();
            $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
            
            $xpath = new DOMXPath($dom);
            
            // Try to find review elements (adjust selectors based on actual Yandex Maps HTML structure)
            // Use most specific selector first to avoid matching nested elements
            $reviewSelectors = [
                "//div[contains(@class, 'business-review-view__body')]/..",  // Parent of review body
                "//div[contains(@class, 'business-reviews-card-view__review')]",
                "//div[contains(@class, 'business-review-view') and not(contains(@class, '__'))]",  // Main review container without modifiers
                "//article[contains(@class, 'review')]",
            ];

            $reviewNodes = null;
            foreach ($reviewSelectors as $selector) {
                $reviewNodes = $xpath->query($selector);
                if ($reviewNodes && $reviewNodes->length > 0) {
                    Log::info("Found {$reviewNodes->length} review nodes using selector: {$selector}");
                    break;
                }
            }
            
            if (!$reviewNodes || $reviewNodes->length === 0) {
                Log::warning("No review nodes found in HTML DOM");
                return [];
            }
            
            $count = 0;
            foreach ($reviewNodes as $reviewNode) {
                if ($count >= $limit) {
                    break;
                }
                
                $review = $this->parseReviewNode($xpath, $reviewNode);
                if ($review) {
                    // Create unique hash to detect duplicates
                    $reviewHash = md5($review['author'] . $review['text'] . $review['rating'] . $review['timestamp']);
                    
                    // Skip if we've already seen this review
                    if (in_array($reviewHash, $seenHashes)) {
                        Log::debug("Skipping duplicate review: {$reviewHash}");
                        continue;
                    }
                    
                    // Add unique ID for frontend
                    $review['id'] = $reviewHash;
                    
                    $seenHashes[] = $reviewHash;
                    $reviews[] = $review;
                    $count++;
                }
            }
            
            libxml_clear_errors();
            libxml_use_internal_errors(false);
            
            Log::info("Parsed {$count} unique reviews (filtered from " . count($reviewNodes) . " nodes)");
            
        } catch (Exception $e) {
            Log::error('Error parsing HTML: ' . $e->getMessage());
        }
        
        return $reviews;
            }

    /**
     * Parse single review node from DOM
     */
    private function parseReviewNode(DOMXPath $xpath, DOMNode $reviewNode): ?array
    {
        try {
            // Extract author name - try multiple strategies
            $author = 'Аноним';
            $authorSelectors = [
                ".//div[contains(@class, 'business-review-view__author')]//span[1]",
                ".//span[contains(@class, 'business-review-view__author')]",
                ".//a[contains(@class, 'business-review-view__author')]",
                ".//div[contains(@class, 'business-review-view__author')]",
            ];
            
            foreach ($authorSelectors as $selector) {
                $nodes = $xpath->query($selector, $reviewNode);
                if ($nodes && $nodes->length > 0) {
                    $authorText = trim($nodes->item(0)->textContent);
                    // Skip if it's a button or link text
                    if (!empty($authorText) && 
                        !in_array(mb_strtolower($authorText), ['подписаться', 'subscribe', 'ответить', 'reply'])) {
                        $author = $authorText;
                        break;
                    }
                }
            }
                
            // Extract rating from aria-label attribute
            $rating = 0;
            $ratingNodes = $xpath->query(".//span[@aria-label]", $reviewNode);
            if ($ratingNodes && $ratingNodes->length > 0) {
                foreach ($ratingNodes as $ratingNode) {
                    $ariaLabel = $ratingNode->getAttribute('aria-label');
                    // Look for pattern like "5 звёзд" or "4 звезды"
                    if (preg_match('/(\d+)\s*звезд/iu', $ariaLabel, $matches)) {
                        $rating = (int) $matches[1];
                        break;
                    }
                }
            }
            
            // If no rating found, try text extraction
            if ($rating === 0) {
            $ratingSelectors = [
                    ".//span[contains(@class, 'business-rating-badge-view__rating-text')]",
                    ".//div[contains(@class, 'business-rating-badge-view__rating')]",
            ];
                foreach ($ratingSelectors as $selector) {
                    $nodes = $xpath->query($selector, $reviewNode);
                    if ($nodes && $nodes->length > 0) {
                        $ratingText = trim($nodes->item(0)->textContent);
                        $ratingNum = (int) preg_replace('/[^0-9]/', '', $ratingText);
                        if ($ratingNum > 0 && $ratingNum <= 5) {
                            $rating = $ratingNum;
                            break;
                        }
                    }
                }
            }
            
            // Extract review text - be more specific to avoid buttons
            $text = '';
            $textSelectors = [
                ".//span[contains(@class, 'business-review-view__body-text') and not(contains(@class, 'button'))]",
                ".//div[contains(@class, 'business-review-view__body')]//span[not(contains(@class, 'button'))]",
                ".//div[contains(@class, 'business-review-view__text')]",
                    ];
            
            foreach ($textSelectors as $selector) {
                $nodes = $xpath->query($selector, $reviewNode);
                if ($nodes && $nodes->length > 0) {
                    $extractedText = trim($nodes->item(0)->textContent);
                    // Make sure it's not a button text
                    if (!empty($extractedText) && 
                        strlen($extractedText) > 10 && // Reviews are typically longer
                        !in_array(mb_strtolower($extractedText), ['подписаться', 'subscribe', 'ответить', 'reply', 'читать полностью'])) {
                        $text = $extractedText;
                        break;
                    }
                }
            }
            
            // Extract date with more specificity
            $dateText = '';
            $dateSelectors = [
                ".//span[contains(@class, 'business-review-view__date')]",
                ".//meta[@itemprop='datePublished']/@content",
                ".//time/@datetime",
                ".//time",
            ];
            
            foreach ($dateSelectors as $selector) {
                $nodes = $xpath->query($selector, $reviewNode);
                if ($nodes && $nodes->length > 0) {
                    $node = $nodes->item(0);
                    if ($node instanceof DOMAttr) {
                        $dateText = $node->value;
                    } else {
                        $dateText = trim($node->textContent);
                    }
                    if (!empty($dateText)) {
                        break;
                    }
                }
            }
            
            $timestamp = $this->parseDateText($dateText);
            
            // Only return review if we have meaningful data
            if ((empty($author) || $author === 'Аноним') && empty($text)) {
                return null;
            }
            
            // If text is still "Подписаться" or similar, skip this review
            if (!empty($text) && in_array(mb_strtolower($text), ['подписаться', 'subscribe'])) {
            return null;
            }
            
            return [
                'author' => $author,
                'rating' => $rating,
                'text' => trim($text),
                'date' => $this->formatDate($timestamp),
                'timestamp' => $timestamp,
            ];

        } catch (Exception $e) {
            Log::error('Error parsing review node: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Extract text from multiple possible selectors
     */
    private function extractTextFromSelectors(DOMXPath $xpath, DOMNode $contextNode, array $selectors, string $default = ''): string
    {
        foreach ($selectors as $selector) {
            $nodes = $xpath->query($selector, $contextNode);
            if ($nodes && $nodes->length > 0) {
                $text = trim($nodes->item(0)->textContent);
                if (!empty($text)) {
                    return $text;
                }
            }
        }
        return $default;
    }
    
    /**
     * Parse date text to timestamp
     */
    private function parseDateText(string $dateText): int
    {
        if (empty($dateText)) {
            return time();
        }
        
        // Handle relative dates in Russian
        $dateText = mb_strtolower(trim($dateText));
        
        // "сегодня", "вчера", etc.
        if (strpos($dateText, 'сегодня') !== false || strpos($dateText, 'today') !== false) {
            return strtotime('today');
        }
        if (strpos($dateText, 'вчера') !== false || strpos($dateText, 'yesterday') !== false) {
            return strtotime('yesterday');
        }
        
        // Handle "N дней назад", "N недель назад", etc.
        if (preg_match('/(\d+)\s*(день|дня|дней|неделю|недели|недель|месяц|месяца|месяцев)\s*назад/iu', $dateText, $matches)) {
            $num = (int) $matches[1];
            $unit = mb_strtolower($matches[2]);
            
            if (strpos($unit, 'день') !== false || strpos($unit, 'дня') !== false || strpos($unit, 'дней') !== false) {
                return strtotime("-{$num} days");
            } elseif (strpos($unit, 'недел') !== false) {
                return strtotime("-{$num} weeks");
            } elseif (strpos($unit, 'месяц') !== false) {
                return strtotime("-{$num} months");
            }
        }
        
        // Try to parse ISO date format (from meta tags)
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $dateText)) {
            $timestamp = strtotime($dateText);
            if ($timestamp !== false) {
                return $timestamp;
            }
        }
        
        // Try to parse as regular date
        $timestamp = strtotime($dateText);
        if ($timestamp !== false) {
            return $timestamp;
        }
        
        // If all else fails, return current time
        return time();
    }

    /**
     * Parse reviews from JSON embedded in HTML (state-view script)
     */
    private function parseReviewsFromJSON(string $html, int $limit): array
    {
        $reviews = [];
        $seenHashes = []; // Track unique reviews to prevent duplicates
        
        try {
            // Extract JSON from <script type="application/json" class="state-view">
            if (preg_match('/<script[^>]*type="application\/json"[^>]*class="state-view"[^>]*>(.*?)<\/script>/s', $html, $matches)) {
                $jsonData = $matches[1];
                $data = json_decode($jsonData, true);
                
                if (!$data) {
                    Log::error("Failed to decode JSON from state-view");
                    return [];
                }
                
                Log::info("Successfully decoded state-view JSON, searching for reviews...");
                
                // Search for reviews in the data structure
                $reviewsData = $this->findReviewsInData($data);
                
                if (empty($reviewsData)) {
                    Log::warning("No reviews found in JSON data");
                    return [];
                }
                
                Log::info("Found " . count($reviewsData) . " reviews in JSON");
                
                // Parse each review
                $count = 0;
                foreach ($reviewsData as $reviewData) {
                    if ($count >= $limit) {
                        break;
                    }
                    
                    if (!is_array($reviewData)) {
                        continue;
                    }
                    
                    $review = [
                        'author' => $this->extractAuthor($reviewData),
                        'rating' => $this->extractRating($reviewData),
                        'text' => $this->extractText($reviewData),
                        'date' => $this->formatDate($this->extractTimestamp($reviewData)),
                        'timestamp' => $this->extractTimestamp($reviewData),
                    ];
                    
                    // Only add if we have meaningful data
                    if (!empty($review['text']) || !empty($review['author'])) {
                        // Create unique hash to detect duplicates
                        $reviewHash = md5($review['author'] . $review['text'] . $review['rating'] . $review['timestamp']);
                        
                        // Skip if we've already seen this review
                        if (in_array($reviewHash, $seenHashes)) {
                            Log::debug("Skipping duplicate review from JSON: {$reviewHash}");
                            continue;
                        }
                        
                        // Add unique ID for frontend
                        $review['id'] = $reviewHash;
                        
                        $seenHashes[] = $reviewHash;
                        $reviews[] = $review;
                        $count++;
                    }
                }
            } else {
                Log::warning("No state-view script tag found in HTML");
            }

        } catch (Exception $e) {
            Log::error('Error parsing JSON from HTML: ' . $e->getMessage());
        }
        
        return $reviews;
    }

    /**
     * Recursively find reviews array in JSON data
     */
    private function findReviewsInData(array $data, int $depth = 0): array
    {
        if ($depth > 15) {
            return [];
        }
        
        // Check if current level has reviews
        $possibleReviewKeys = ['reviews', 'items', 'data', 'list', 'reviewsList', 'businessReviews'];
        
        foreach ($possibleReviewKeys as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                // Check if this looks like a reviews array
                if ($this->looksLikeReviewsArray($data[$key])) {
                    return $data[$key];
                }
            }
        }
        
        // Recursively search nested arrays
        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->findReviewsInData($value, $depth + 1);
                if (!empty($found)) {
                    return $found;
                }
            }
        }
        
            return [];
        }

    /**
     * Check if array looks like reviews data
     */
    private function looksLikeReviewsArray(array $data): bool
    {
        if (empty($data)) {
            return false;
            }

        // Check if first element has review-like keys
        $firstElement = reset($data);
        if (!is_array($firstElement)) {
            return false;
        }
        
        $reviewKeys = ['text', 'author', 'rating', 'user', 'comment', 'review', 'stars'];
        $matchCount = 0;
        
        foreach ($reviewKeys as $key) {
            if (isset($firstElement[$key])) {
                $matchCount++;
        }
        }
        
        // If at least 2 review-like keys found, consider it a reviews array
        return $matchCount >= 2;
    }


    /**
     * Extract author from review data
     */
    private function extractAuthor(array $review): string
    {
        // Try different author field variations
        if (isset($review['author'])) {
            if (is_array($review['author'])) {
                return $review['author']['name'] 
                    ?? $review['author']['displayName'] 
                    ?? $review['author']['title'] 
                    ?? 'Аноним';
            }
            return (string) $review['author'];
        }
        
        if (isset($review['userName'])) {
            return (string) $review['userName'];
        }
        
        if (isset($review['user'])) {
            if (is_array($review['user'])) {
                return $review['user']['name'] 
                    ?? $review['user']['displayName'] 
                    ?? 'Аноним';
            }
            return (string) $review['user'];
        }

        if (isset($review['authorName'])) {
            return (string) $review['authorName'];
        }

        return 'Аноним';
    }

    /**
     * Extract rating from review data
     */
    private function extractRating(array $review): int
    {
        $possibleKeys = ['rating', 'score', 'stars', 'businessRating', 'ratingValue'];
        
        foreach ($possibleKeys as $key) {
            if (isset($review[$key]) && is_numeric($review[$key])) {
                return (int) $review[$key];
            }
        }

        return 0;
    }

    /**
     * Extract text from review data
     */
    private function extractText(array $review): string
    {
        $possibleKeys = ['text', 'reviewText', 'comment', 'body', 'content', 'message'];
        
        foreach ($possibleKeys as $key) {
            if (isset($review[$key]) && is_string($review[$key])) {
                return $review[$key];
            }
        }

        return '';
    }

    /**
     * Extract timestamp from review data
     */
    private function extractTimestamp(array $review): int
    {
        $timeFields = ['updatedTime', 'createdTime', 'date', 'time', 'timestamp', 'publishedAt', 'createdAt', 'updatedAt'];
        
        foreach ($timeFields as $field) {
            if (isset($review[$field])) {
                if (is_numeric($review[$field])) {
                    $timestamp = (int) $review[$field];
                    // If timestamp is in milliseconds, convert to seconds
                    if ($timestamp > 10000000000) {
                        $timestamp = (int) ($timestamp / 1000);
                    }
                    return $timestamp;
                }
                // Try to parse as date string
                $timestamp = strtotime($review[$field]);
                if ($timestamp !== false) {
                    return $timestamp;
                }
            }
        }
        
        return time();
    }

    /**
     * Format date to readable format
     */
    private function formatDate(mixed $date): string
    {
        if (empty($date)) {
            return date('d.m.Y H:i');
        }

        try {
            if (is_numeric($date)) {
                return date('d.m.Y H:i', $date);
            }
            return date('d.m.Y H:i', strtotime($date));
        } catch (Exception $e) {
            return date('d.m.Y H:i');
        }
    }

    /**
     * Get organization rating and total reviews count from HTML parsing
     */
    public function getOrganizationStats(string $organizationId): array
    {
        try {
            Log::info("Fetching stats for organization: {$organizationId}");
            
            // Load organization reviews page (more reliable for getting total review count)
            $pageUrl = self::YANDEX_MAPS_URL . "/{$organizationId}/reviews/";
            Log::info("Loading organization reviews page: {$pageUrl}");

            $response = Http::withOptions([
                'cookies' => $this->cookieJar,
                'verify' => false,
            ])
            ->timeout(30)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                'Accept-Language' => 'ru-RU,ru;q=0.9,en-US;q=0.8,en;q=0.7',
            ])
            ->get($pageUrl);

            if (!$response->successful()) {
                Log::error("Failed to load organization page: HTTP {$response->status()}");
                return [
                    'rating' => 0,
                    'total_reviews' => 0,
                ];
            }

            $html = $response->body();
            Log::info("Reviews page loaded, HTML size: " . strlen($html) . " bytes");

            // On reviews page, try HTML parsing first (header has accurate total count)
            Log::info("Extracting stats from reviews page HTML");
            $stats = $this->extractStatsFromHTML($html);
            
            // If HTML extraction failed, fallback to JSON
            if ($stats['rating'] === 0 && $stats['total_reviews'] === 0) {
                Log::info("HTML extraction failed, trying JSON extraction as fallback");
                $stats = $this->extractStatsFromJSON($html);
            }
            
            Log::info("Extracted stats", $stats);
            
            return $stats;
            
        } catch (Exception $e) {
            Log::error('Failed to fetch organization stats: ' . $e->getMessage());
            return [
                'rating' => 0,
                'total_reviews' => 0,
            ];
        }
    }

    /**
     * Extract stats from JSON state in HTML
     */
    private function extractStatsFromJSON(string $html): array
    {
        $rating = 0.0;
        $totalReviews = 0;

        try {
            // Try multiple JSON extraction patterns
            $patterns = [
                '/<script[^>]*type="application\/json"[^>]*class="state-view"[^>]*>(.*?)<\/script>/s',
                '/<script[^>]*class="state-view"[^>]*type="application\/json"[^>]*>(.*?)<\/script>/s',
                '/<script[^>]*id="initial-state"[^>]*>(.*?)<\/script>/s',
            ];
            
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $html, $matches)) {
                    $jsonData = $matches[1];
                    $data = json_decode($jsonData, true);
                    
                    if ($data && is_array($data)) {
                        Log::info("Successfully decoded JSON, searching for stats...");
                        $this->searchStatsInData($data, $rating, $totalReviews);
                        
                        if ($rating > 0 || $totalReviews > 0) {
                            Log::info("Found stats in JSON: rating={$rating}, reviews={$totalReviews}");
                            break;
                        }
                    }
                }
            }
            
            if ($rating === 0.0 && $totalReviews === 0) {
                Log::warning("No stats found in any JSON pattern");
            }
            
        } catch (Exception $e) {
            Log::error('Error extracting stats from JSON: ' . $e->getMessage());
        }
        
        return [
            'rating' => round($rating, 1),
            'total_reviews' => $totalReviews,
        ];
    }
    
    /**
     * Extract stats from HTML DOM
     */
    private function extractStatsFromHTML(string $html): array
    {
        $rating = 0.0;
        $totalReviews = 0;
        
        try {
            libxml_use_internal_errors(true);
            
            $dom = new DOMDocument();
            $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
            
            $xpath = new DOMXPath($dom);
            
            // Try to find rating with expanded selectors
            $ratingSelectors = [
                "//span[contains(@class, 'business-rating-badge-view__rating')]",
                "//span[contains(@class, 'business-rating-badge-view__rating-text')]",
                "//div[contains(@class, 'business-summary-rating')]//span",
                "//span[contains(@itemprop, 'ratingValue')]",
                "//meta[@itemprop='ratingValue']/@content",
                "//*[contains(@class, 'rating-badge')]//span",
                "//*[contains(@class, 'business-card-title-view__rating')]",
            ];
            
            foreach ($ratingSelectors as $selector) {
                $nodes = $xpath->query($selector);
                if ($nodes && $nodes->length > 0) {
                    $node = $nodes->item(0);
                    
                    // Handle both text nodes and attribute nodes
                    if ($node instanceof DOMAttr) {
                        $ratingText = $node->value;
                    } else {
                        $ratingText = trim($node->textContent);
                    }
                    
                    // Replace comma with dot and convert to float
                    $ratingText = str_replace(',', '.', $ratingText);
                    $extractedRating = (float) preg_replace('/[^0-9.]/', '', $ratingText);
                    
                    if ($extractedRating > 0 && $extractedRating <= 5) {
                        $rating = $extractedRating;
                        Log::info("Found rating in HTML with selector '{$selector}': {$rating}");
                        break;
                    }
                }
            }
            
            // Try to find review count with expanded selectors
            $reviewCountSelectors = [
                "//h2[contains(@class, 'card-section-header__title')]",  // Main reviews page header (most specific)
                "//div[contains(@class, 'business-reviews-card-view__title')]//h2",  // Reviews page title h2
                "//span[contains(@class, 'business-header-rating-view__text')]",
                "//span[contains(@class, 'business-rating-amount-view')]",
                "//div[contains(@class, 'business-reviews-count')]",
                "//span[contains(@itemprop, 'reviewCount')]",
                "//meta[@itemprop='reviewCount']/@content",
                "//*[contains(@class, 'business-card-title-view__count')]",
            ];
            
            foreach ($reviewCountSelectors as $selector) {
                $nodes = $xpath->query($selector);
                if ($nodes && $nodes->length > 0) {
                    $node = $nodes->item(0);
                    
                    // Handle both text nodes and attribute nodes
                    if ($node instanceof DOMAttr) {
                        $countText = $node->value;
                    } else {
                        $countText = trim($node->textContent);
                    }
                    
                    // Extract number from text like "380 отзывов" or "1 234 отзыва"
                    $countText = str_replace([' ', "\xc2\xa0"], '', $countText); // Remove spaces and nbsp
                    if (preg_match('/(\d+)/', $countText, $matches)) {
                        $extractedCount = (int) $matches[1];
                        if ($extractedCount > 0) {
                            $totalReviews = $extractedCount;
                            Log::info("Found review count in HTML with selector '{$selector}': {$totalReviews}");
                            break;
                        }
                    }
                }
            }
            
            libxml_clear_errors();
            libxml_use_internal_errors(false);
            
        } catch (Exception $e) {
            Log::error('Error extracting stats from HTML: ' . $e->getMessage());
        }

        return [
            'rating' => round($rating, 1),
            'total_reviews' => $totalReviews,
        ];
    }

    /**
     * Recursively search for stats in data
     */
    private function searchStatsInData(array $data, float &$rating, int &$totalReviews, int $depth = 0): void
    {
        if ($depth > 20 || ($rating > 0 && $totalReviews > 0)) {
            return;
        }
        
        foreach ($data as $key => $value) {
            // Check for rating keys - expanded list
            $ratingKeys = [
                'rating', 
                'ratingValue', 
                'averageRating', 
                'aggregateRating',
                'overallRating',
                'score',
                'stars'
            ];
            
            if ($rating === 0.0 && in_array($key, $ratingKeys, true)) {
                if (is_numeric($value) && $value > 0) {
                    $rating = (float) $value;
                    Log::info("Found rating at depth {$depth}, key '{$key}': {$rating}");
                } elseif (is_array($value) && isset($value['value'])) {
                    $rating = (float) $value['value'];
                    Log::info("Found rating at depth {$depth}, key '{$key}' with nested value: {$rating}");
                }
            }
            
            // Check for review count keys - expanded list
            $reviewCountKeys = [
                'reviewCount',
                'reviewsCount', 
                'totalReviews',
                'total',
                'count',
                'reviews',
                'numberOfReviews',
                'reviewsTotal'
            ];
            
            if ($totalReviews === 0 && in_array($key, $reviewCountKeys, true)) {
                if (is_numeric($value) && $value > 0) {
                    $totalReviews = (int) $value;
                    Log::info("Found review count at depth {$depth}, key '{$key}': {$totalReviews}");
                } elseif (is_array($value) && isset($value['value'])) {
                    $totalReviews = (int) $value['value'];
                    Log::info("Found review count at depth {$depth}, key '{$key}' with nested value: {$totalReviews}");
                }
            }
            
            // Recurse into nested arrays
            if (is_array($value) && !($rating > 0 && $totalReviews > 0)) {
                $this->searchStatsInData($value, $rating, $totalReviews, $depth + 1);
            }
        }
    }
}
