<?php

namespace App\Services;

use App\Models\AttendanceSetting;
use App\Models\CompanySetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class OfficeGeofence
{
    public const RADIUS_METERS = 100;

    /**
     * Ensure company_settings and its location/coordinate columns exist on the active tenant connection.
     */
    public static function ensureCompanySettingsSchema(): void
    {
        $schema = Schema::connection('tenant');
        if (! $schema->hasTable('company_settings')) {
            (require database_path('migrations/tenant/2026_06_20_000004_create_missing_company_settings_table.php'))->up();
        }
        (require database_path('migrations/tenant/2026_08_11_000001_add_company_location_to_company_settings_table.php'))->up();
        (require database_path('migrations/tenant/2026_08_12_000001_add_company_logo_to_company_settings_table.php'))->up();
        (require database_path('migrations/tenant/2026_12_01_000001_add_coordinates_to_company_settings_table.php'))->up();
    }

    /**
     * Ensure attendance_settings has the configurable clock_in_radius_meters column.
     */
    public static function ensureAttendanceSettingsRadiusSchema(): void
    {
        $schema = Schema::connection('tenant');
        if ($schema->hasTable('attendance_settings') && ! $schema->hasColumn('attendance_settings', 'clock_in_radius_meters')) {
            (require database_path('migrations/tenant/2026_12_01_000002_add_clock_in_radius_to_attendance_settings_table.php'))->up();
        }
    }

    /**
     * Configured clock-in radius in meters from Attendance Settings (defaults to 100m).
     */
    public static function radiusMeters(): int
    {
        try {
            $schema = Schema::connection('tenant');
            if ($schema->hasTable('attendance_settings')) {
                if (! $schema->hasColumn('attendance_settings', 'clock_in_radius_meters')) {
                    self::ensureAttendanceSettingsRadiusSchema();
                }
                $setting = AttendanceSetting::first();
                if ($setting) {
                    $configured = (int) ($setting->getAttributes()['clock_in_radius_meters'] ?? 0);
                    if ($configured > 0) {
                        return $configured;
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return self::RADIUS_METERS;
    }

    public static function distanceInMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $latFrom = deg2rad($lat1);
        $latTo = deg2rad($lat2);
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2)
            + cos($latFrom) * cos($latTo) * sin($lonDelta / 2) * sin($lonDelta / 2);

        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    public static function isUserWfh(?User $user, ?Carbon $now = null): bool
    {
        if (! $user) {
            return false;
        }
        $date = ($now ?? Carbon::now(config('app.timezone', 'Asia/Kolkata')))->toDateString();

        return WorkScheduleService::isUserWfhOnDate($user->id, $date) !== null;
    }

    /**
     * Read configured office coordinates and address from the company profile (never hardcoded).
     */
    public static function forUser(?User $user = null, ?Carbon $now = null): array
    {
        $lat = null;
        $lng = null;
        $address = null;

        try {
            $schema = Schema::connection('tenant');
            if ($schema->hasTable('company_settings')) {
                if (! $schema->hasColumn('company_settings', 'company_latitude') || ! $schema->hasColumn('company_settings', 'company_longitude')) {
                    (require database_path('migrations/tenant/2026_12_01_000001_add_coordinates_to_company_settings_table.php'))->up();
                }
                $setting = CompanySetting::first();
                if ($setting) {
                    $rawLat = $setting->getAttributes()['company_latitude'] ?? null;
                    $rawLng = $setting->getAttributes()['company_longitude'] ?? null;
                    $lat = ($rawLat !== null && $rawLat !== '') ? (float) $rawLat : null;
                    $lng = ($rawLng !== null && $rawLng !== '') ? (float) $rawLng : null;
                    $address = trim((string) ($setting->company_location ?? '')) ?: null;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if (! $address) {
            try {
                $company = app(CompanyContext::class)->current();
                $address = trim((string) ($company?->address ?? '')) ?: null;
            } catch (\Throwable $e) {
            }
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'radius' => self::radiusMeters(),
            'address' => $address ?: 'Company Office',
            'configured' => $lat !== null && $lng !== null,
            'is_wfh' => self::isUserWfh($user, $now),
        ];
    }

    /**
     * Enforce the 100-meter company location geofence on clock-in unless marked Work From Home.
     */
    public static function authorizeClockIn(User $actor, Carbon $now, ?float $lat, ?float $lng): array
    {
        $office = self::forUser($actor, $now);
        $isWfh = $office['is_wfh'];
        $distance = ($lat !== null && $lng !== null && $office['configured'])
            ? self::distanceInMeters($office['lat'], $office['lng'], $lat, $lng)
            : null;

        if ($isWfh) {
            return [
                'allowed' => true,
                'is_wfh' => true,
                'distance' => $distance,
                'message' => null,
                'office' => $office,
            ];
        }

        // Only Company Admin / Super Admin / Client are outside the workforce clock-in requirement.
        if (! AttendanceClockPolicy::appliesTo($actor)) {
            return [
                'allowed' => true,
                'is_wfh' => false,
                'distance' => $distance,
                'message' => null,
                'office' => $office,
            ];
        }

        if (! $office['configured']) {
            return [
                'allowed' => false,
                'is_wfh' => false,
                'distance' => null,
                'message' => 'Office location coordinates are not configured. Ask your company admin to set the company address, latitude, and longitude in Company Profile.',
                'office' => $office,
            ];
        }

        if ($lat === null || $lng === null) {
            return [
                'allowed' => false,
                'is_wfh' => false,
                'distance' => null,
                'message' => 'Your GPS location is required to clock in. Allow browser location access and try again.',
                'office' => $office,
            ];
        }

        $radius = (int) ($office['radius'] ?? self::RADIUS_METERS);

        if ($distance > $radius) {
            return [
                'allowed' => false,
                'is_wfh' => false,
                'distance' => $distance,
                'message' => 'Clock-in denied: you are ' . round($distance) . ' meters from the office location. You must be within ' . $radius . ' meters of the office unless marked as Work From Home.',
                'office' => $office,
            ];
        }

        return [
            'allowed' => true,
            'is_wfh' => false,
            'distance' => $distance,
            'message' => null,
            'office' => $office,
        ];
    }

    /**
     * Resolve an office street/city address to decimal coordinates without blocking offline environments.
     */
    public static function geocodeAddress(string $address): ?array
    {
        $normalized = trim((string) preg_replace('/\s+/', ' ', $address));
        if (mb_strlen($normalized) < 3) {
            return null;
        }

        $nominatimDown = false;
        if ($hit = self::lookupNominatim($normalized, $nominatimDown)) {
            return $hit;
        }

        if ($hit = self::lookupArcGis($normalized)) {
            return $hit;
        }

        if ($nominatimDown) {
            return null;
        }

        foreach (array_slice(self::buildAddressCandidates($normalized), 1, 3) as $candidate) {
            if ($hit = self::lookupNominatim($candidate, $nominatimDown)) {
                return $hit;
            }
            if ($nominatimDown) {
                return null;
            }
        }

        return null;
    }

    public static function buildAddressCandidates(string $address): array
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $address));
        if ($clean === '') {
            return [];
        }

        $candidates = [$clean];
        $stripped = trim((string) preg_replace('/^(?:\d+(?:st|nd|rd|th)?\s+floor|floor\s*#?\d*|flat\s*#?\w*|suite\s*#?\w*|unit\s*#?\w*|[a-z0-9\s.-]*\bbldg\.?|[a-z0-9\s.-]*\bbuilding)\s*,\s*/i', '', $clean));
        if ($stripped !== '' && $stripped !== $clean) {
            $candidates[] = $stripped;
        }

        $parts = array_values(array_filter(array_map('trim', explode(',', $clean)), fn ($p) => $p !== ''));
        for ($i = 1; $i < count($parts) && count($candidates) < 5; $i++) {
            $slice = array_slice($parts, $i);
            if (count($slice) >= 2 || preg_match('/\d{4,}/', $slice[0])) {
                $candidates[] = implode(', ', $slice);
            }
        }

        return array_values(array_unique($candidates));
    }

    private static function geocodeHttp()
    {
        $options = defined('CURL_IPRESOLVE_V4')
            ? ['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]]
            : [];

        return Http::timeout(4)->connectTimeout(2)->withOptions($options);
    }

    private static function formatGeocodeHit(mixed $lat, mixed $lng, string $matchedAddress, string $source): ?array
    {
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return null;
        }
        $latFloat = (float) $lat;
        $lngFloat = (float) $lng;
        if ($latFloat < -90 || $latFloat > 90 || $lngFloat < -180 || $lngFloat > 180) {
            return null;
        }

        return [
            'lat' => round($latFloat, 7),
            'lng' => round($lngFloat, 7),
            'matched_address' => trim($matchedAddress),
            'source' => $source,
        ];
    }

    private static function lookupNominatim(string $query, bool &$connectionFailed = false): ?array
    {
        try {
            $response = self::geocodeHttp()
                ->withHeaders([
                    'User-Agent' => 'PMS-OfficeGeofence/1.0',
                    'Accept-Language' => 'en',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'format' => 'jsonv2',
                    'limit' => 1,
                    'q' => $query,
                ]);

            if (! $response->ok()) {
                return null;
            }
            $first = $response->json()[0] ?? null;
            if (! is_array($first)) {
                return null;
            }

            return self::formatGeocodeHit(
                $first['lat'] ?? null,
                $first['lon'] ?? null,
                (string) ($first['display_name'] ?? $query),
                'nominatim'
            );
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $connectionFailed = true;
            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function lookupArcGis(string $query): ?array
    {
        try {
            $response = self::geocodeHttp()
                ->get('https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/findAddressCandidates', [
                    'SingleLine' => $query,
                    'f' => 'pjson',
                    'maxLocations' => 1,
                ]);

            if (! $response->ok()) {
                return null;
            }
            $candidate = $response->json('candidates.0');
            if (! is_array($candidate) || (float) ($candidate['score'] ?? 0) < 55) {
                return null;
            }

            return self::formatGeocodeHit(
                $candidate['location']['y'] ?? null,
                $candidate['location']['x'] ?? null,
                (string) ($candidate['address'] ?? $query),
                'arcgis'
            );
        } catch (\Throwable $e) {
            return null;
        }
    }
}
