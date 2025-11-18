<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\YandexSettings;
use App\Services\YandexMapsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    protected YandexMapsService $yandexService;

    public function __construct(YandexMapsService $yandexService)
    {
        $this->yandexService = $yandexService;
    }

    /**
     * Show settings page
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $settings = $user->yandexSettings;

        return Inertia::render('Settings', [
            'settings' => $settings,
        ]);
    }

    /**
     * Update Yandex Maps settings
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'yandex_url' => 'required|url',
        ]);

        $user = $request->user();
        $organizationId = $this->yandexService->extractOrganizationId($validated['yandex_url']);

        if (!$organizationId) {
            return back()->withErrors([
                'yandex_url' => 'Неверный формат URL Яндекс.Карт. Пожалуйста, укажите правильный URL организации.',
            ]);
        }

        YandexSettings::updateOrCreate(
            ['user_id' => $user->id],
            [
                'yandex_url' => $validated['yandex_url'],
                'organization_id' => $organizationId,
            ]
        );

        return redirect()->back()->with('success', 'Настройки успешно обновлены!');
    }
}

