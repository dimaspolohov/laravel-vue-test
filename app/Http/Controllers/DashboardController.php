<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\YandexMapsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    protected YandexMapsService $yandexService;

    public function __construct(YandexMapsService $yandexService)
    {
        $this->yandexService = $yandexService;
    }

    /**
     * Show dashboard with reviews
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $settings = $user->yandexSettings;
        
        $reviews = [];
        $stats = [
            'rating' => 0,
            'total_reviews' => 0,
        ];

        if ($settings && $settings->organization_id) {
            $reviews = $this->yandexService->fetchReviews($settings->organization_id, 10);
            $stats = $this->yandexService->getOrganizationStats($settings->organization_id);
        }

        return Inertia::render('Dashboard', [
            'reviews' => $reviews,
            'stats' => $stats,
            'hasSettings' => $settings !== null && $settings->yandex_url !== null,
        ]);
    }
}

