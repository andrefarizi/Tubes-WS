<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Geocoding dan rute lewat server, supaya browser tidak perlu mengirim
 * ratusan permintaan setiap kali peta dibuka.
 */
class GoogleMapsService
{
    private const GEOCODE_URL = 'https://maps.googleapis.com/maps/api/geocode/json';
    private const ROUTES_URL = 'https://routes.googleapis.com/directions/v2:computeRoutes';
    private const OSRM_URL = 'https://router.project-osrm.org/route/v1/driving/';

    // Batas kasar Sumatera Utara; hasil di luar ini pasti salah alamat.
    private const BOUNDS = ['south' => -1.0, 'north' => 4.5, 'west' => 97.0, 'east' => 100.6];

    private const PLACE_TYPES = ['car_dealer', 'car_repair', 'establishment'];

    /**
     * @param  array<int|string, array{nama: string, alamat: string, lokasi: string}>  $showrooms
     * @return array<int|string, array{lat: float, lng: float}|null> dengan kunci yang sama
     */
    public function locateShowrooms(array $showrooms): array
    {
        $found = [];
        $missing = [];

        foreach ($showrooms as $key => $showroom) {
            $found[$key] = config('maps.known_coordinates')[$showroom['nama']]
                ?? Cache::get($this->cacheKey($showroom));

            if ($found[$key] === null) {
                $missing[$key] = $showroom;
            }
        }

        foreach (array_chunk($missing, 40, true) as $chunk) {
            $queries = [];
            foreach ($chunk as $key => $s) {
                $queries["$key|alamat"] = "{$s['alamat']}, {$s['lokasi']}, Sumatera Utara";
                $queries["$key|nama"] = "{$s['nama']}, {$s['alamat']}, {$s['lokasi']}, Sumatera Utara";
            }

            $results = $this->geocodeMany($queries);

            foreach ($chunk as $key => $s) {
                $best = $this->pickBest($s['alamat'], $results["$key|alamat"], $results["$key|nama"]);
                if ($best) {
                    $found[$key] = ['lat' => $best['lat'], 'lng' => $best['lng']];
                    Cache::put($this->cacheKey($s), $found[$key], now()->addDays(config('maps.cache_days')));
                }
            }
        }

        return $found;
    }

    /** Geocode alamat bebas yang diketik pengguna. */
    public function locateAddress(string $address): ?array
    {
        $cacheKey = 'maps.address.' . md5(mb_strtolower($address));
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $result = $this->geocodeMany(['q' => $address])['q'];
        if (! $result) {
            return null;
        }

        $location = ['lat' => $result['lat'], 'lng' => $result['lng']];
        Cache::put($cacheKey, $location, now()->addDays(config('maps.cache_days')));

        return $location;
    }

    /**
     * Rute mobil: Google Routes API, lalu OSRM bila Google gagal.
     *
     * @return array{distance: int, duration: int, path: array, steps: array, provider: string}|null
     */
    public function route(array $origin, array $destination): ?array
    {
        return $this->googleRoute($origin, $destination) ?? $this->osrmRoute($origin, $destination);
    }

    /** @param array<string, string> $queries */
    private function geocodeMany(array $queries): array
    {
        $responses = Http::pool(function (Pool $pool) use ($queries) {
            foreach ($queries as $key => $address) {
                $pool->as($key)->connectTimeout(5)->timeout(10)->get(self::GEOCODE_URL, [
                    'address' => trim(preg_replace('/\s+/u', ' ', $address), ' ,'),
                    'components' => 'country:ID',
                    'bounds' => '1.0,98.0|4.3,100.5',
                    'language' => 'id',
                    'region' => 'id',
                    'key' => config('maps.google_server_key'),
                ]);
            }
        });

        return array_map(function ($response) {
            // Pool mengembalikan exception (bukan melempar) saat koneksi gagal.
            if ($response instanceof Throwable) {
                Log::warning('Geocoding: koneksi ke Google gagal');

                return null;
            }

            if ($response->json('status') !== 'OK') {
                if ($response->json('status') !== 'ZERO_RESULTS') {
                    Log::warning('Geocoding ditolak: ' . $response->json('status') . ' ' . $response->json('error_message'));
                }

                return null;
            }

            $result = $response->json('results.0');
            $location = $result['geometry']['location'];

            if ($location['lat'] < self::BOUNDS['south'] || $location['lat'] > self::BOUNDS['north']
                || $location['lng'] < self::BOUNDS['west'] || $location['lng'] > self::BOUNDS['east']) {
                return null;
            }

            return [
                'lat' => $location['lat'],
                'lng' => $location['lng'],
                'types' => $result['types'] ?? [],
                'address' => $result['formatted_address'] ?? '',
            ];
        }, $responses);
    }

    /**
     * Pencarian dengan nama biasanya menemukan dealernya langsung, tetapi kadang
     * mengenai cabang lain. Pakai hanya bila cocok dengan alamat di ontologi.
     */
    private function pickBest(string $alamat, ?array $byAddress, ?array $byName): ?array
    {
        if (! $byName || ! $byAddress) {
            return $byAddress ?? $byName;
        }

        $isPlace = (bool) array_intersect(self::PLACE_TYPES, $byName['types']);
        $isNear = $this->distanceKm($byAddress, $byName) <= 3;

        return $isPlace && ($isNear || $this->sameStreet($alamat, $byName['address'])) ? $byName : $byAddress;
    }

    private function sameStreet(string $alamat, string $found): bool
    {
        $street = preg_split('/,|\bno\b|\bkm\b/i', $alamat)[0];
        preg_match_all('/[a-z]{4,}/', mb_strtolower($street), $words);
        $words = array_diff($words[0], ['jalan', 'raya', 'medan']);

        foreach ($words as $word) {
            if (! str_contains(mb_strtolower($found), $word)) {
                return false;
            }
        }

        return $words !== [];
    }

    private function distanceKm(array $a, array $b): float
    {
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;

        return 12742 * asin(sqrt($h));
    }

    private function googleRoute(array $origin, array $destination): ?array
    {
        $point = fn (array $p) => ['location' => ['latLng' => ['latitude' => $p['lat'], 'longitude' => $p['lng']]]];

        try {
            $response = Http::connectTimeout(5)->timeout(15)->withHeaders([
                'X-Goog-Api-Key' => config('maps.google_server_key'),
                'X-Goog-FieldMask' => 'routes.distanceMeters,routes.duration,routes.polyline.geoJsonLinestring,'
                    . 'routes.legs.steps.distanceMeters,routes.legs.steps.navigationInstruction.instructions',
            ])->post(self::ROUTES_URL, [
                'origin' => $point($origin),
                'destination' => $point($destination),
                'travelMode' => 'DRIVE',
                'polylineEncoding' => 'GEO_JSON_LINESTRING',
                'languageCode' => 'id',
            ]);
        } catch (Throwable $e) {
            Log::warning('Routes API: koneksi ke Google gagal');

            return null;
        }

        $route = $response->json('routes.0');
        if (! $route) {
            Log::warning('Routes API gagal: ' . $response->json('error.message', 'rute kosong'));

            return null;
        }

        return [
            'distance' => $route['distanceMeters'] ?? 0,
            'duration' => (int) $route['duration'],
            'path' => $this->toLatLng($route['polyline']['geoJsonLinestring']['coordinates']),
            'steps' => array_map(fn ($step) => [
                'text' => $step['navigationInstruction']['instructions'] ?? 'Lanjutkan',
                'distance' => $step['distanceMeters'] ?? 0,
            ], $route['legs'][0]['steps'] ?? []),
            'provider' => 'google',
        ];
    }

    private function osrmRoute(array $origin, array $destination): ?array
    {
        try {
            $response = Http::connectTimeout(5)->timeout(15)->get(
                self::OSRM_URL . "{$origin['lng']},{$origin['lat']};{$destination['lng']},{$destination['lat']}",
                ['overview' => 'full', 'geometries' => 'geojson', 'steps' => 'true']
            );
        } catch (Throwable $e) {
            return null;
        }

        $route = $response->json('routes.0');
        if (! $route) {
            return null;
        }

        return [
            'distance' => (int) round($route['distance']),
            'duration' => (int) round($route['duration']),
            'path' => $this->toLatLng($route['geometry']['coordinates']),
            'steps' => array_map(fn ($step) => [
                'text' => $this->osrmInstruction($step),
                'distance' => (int) round($step['distance']),
            ], $route['legs'][0]['steps']),
            'provider' => 'osrm',
        ];
    }

    private function osrmInstruction(array $step): string
    {
        $type = $step['maneuver']['type'];
        $road = ($step['name'] ?? '') ?: 'jalan ini';

        if ($type === 'arrive') {
            return 'Tiba di tujuan';
        }
        if ($type === 'depart') {
            return "Mulai perjalanan di $road";
        }
        if (in_array($type, ['roundabout', 'rotary'], true)) {
            return "Masuk bundaran, keluar ke $road";
        }

        $turn = [
            'left' => 'Belok kiri',
            'right' => 'Belok kanan',
            'slight left' => 'Sedikit ke kiri',
            'slight right' => 'Sedikit ke kanan',
            'sharp left' => 'Belok tajam ke kiri',
            'sharp right' => 'Belok tajam ke kanan',
            'uturn' => 'Putar balik',
        ][$step['maneuver']['modifier'] ?? ''] ?? null;

        return $turn && ! in_array($type, ['new name', 'continue'], true) ? "$turn ke $road" : "Lanjutkan di $road";
    }

    /** GeoJSON memakai [lng, lat]; peta memakai [lat, lng]. */
    private function toLatLng(array $coordinates): array
    {
        return array_map(fn ($c) => [$c[1], $c[0]], $coordinates);
    }

    private function cacheKey(array $showroom): string
    {
        return 'maps.showroom.' . md5("{$showroom['nama']}|{$showroom['alamat']}|{$showroom['lokasi']}");
    }
}
