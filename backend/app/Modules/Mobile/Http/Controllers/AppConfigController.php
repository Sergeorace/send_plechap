<?php

namespace App\Modules\Mobile\Http\Controllers;

use App\Modules\Administration\Models\AppVersion;
use App\Modules\Administration\Models\FeatureFlag;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * Configuration à distance de l'application (MOB-04 versions, MOB-13 feature flags).
 * Appelé au démarrage par les apps mobiles avant tout appel authentifié.
 */
class AppConfigController extends ApiController
{
    /** GET /app/config?platform=android&version=1.4.0&lang=fr */
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['sometimes', Rule::in(['android', 'ios', 'web'])],
            'version' => ['sometimes', 'string', 'max:20'],
            'lang' => ['sometimes', 'string', 'max:10'],
        ]);

        $platform = $data['platform'] ?? 'android';
        $version = $data['version'] ?? null;

        $appVersion = Cache::remember(
            "app_version:{$platform}",
            300,
            fn () => AppVersion::where('platform', $platform)->latest()->first()
        );

        $updateRequired = $appVersion && $version
            ? version_compare($version, $appVersion->min_version, '<')
                || ($appVersion->force_update && version_compare($version, $appVersion->latest_version, '<'))
            : false;

        // Flags publics : uniquement ceux explicitement exposés côté client.
        // `rules` peut cibler platform / version / lang.
        $flags = FeatureFlag::where('enabled', true)->get()
            ->filter(fn (FeatureFlag $f) => FeatureFlag::isEnabled($f->key, [
                'platform' => $platform,
                'version' => $version,
                'lang' => $data['lang'] ?? 'fr',
            ]))
            ->mapWithKeys(fn (FeatureFlag $f) => [$f->key => $f->rules['value'] ?? true])
            ->all();

        return $this->ok([
            'platform' => $platform,
            'version' => $version,
            'app_version' => $appVersion ? [
                'min_version' => $appVersion->min_version,
                'latest_version' => $appVersion->latest_version,
                'store_url' => $appVersion->store_url,
                'force_update' => $appVersion->force_update,
            ] : null,
            'update' => [
                'required' => $updateRequired,
                'recommended' => $appVersion && $version
                    ? version_compare($version, $appVersion->latest_version, '<')
                    : false,
            ],
            'features' => $flags,
            'config' => [
                'data_saver_default' => false,
                'gps_interval_seconds' => 8,
                'offer_timeout_seconds' => (int) config('plechap.delivery.offer_timeout_seconds', 60),
            ],
        ]);
    }
}
