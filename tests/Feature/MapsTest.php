<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapsTest extends TestCase
{
    private function geocodeResult(float $lat, float $lng, array $types, string $address): array
    {
        return ['status' => 'OK', 'results' => [[
            'geometry' => ['location' => ['lat' => $lat, 'lng' => $lng]],
            'types' => $types,
            'formatted_address' => $address,
        ]]];
    }

    private function fakeGeocoding(array $byAddress, array $byName): void
    {
        Http::fake(['maps.googleapis.com/*' => fn (Request $r) => Http::response(
            str_starts_with($r['address'], 'Dealer A') ? $byName : $byAddress
        )]);
    }

    private function geocode()
    {
        return $this->getJson('/maps/geocode?' . http_build_query([
            'nama' => 'Dealer A', 'alamat' => 'Jl. M.H Thamrin No.16A', 'lokasi' => 'Medan',
        ]));
    }

    public function test_fuseki_mati_memberi_pesan_yang_jelas(): void
    {
        Http::fake(['localhost:3030/*' => Http::failedConnection()]);

        foreach (['/search', '/showroom/locations', '/showroom/detail?nama=x', '/maps/data'] as $url) {
            $this->getJson($url)->assertStatus(503)->assertJsonPath('error', fn ($e) => str_contains($e, 'Fuseki'));
        }
    }

    public function test_pencarian_mendukung_huruf_ganda(): void
    {
        Http::fake(['localhost:3030/*' => Http::response(['results' => ['bindings' => []]])]);

        $this->getJson('/search?q=tebing+tinggi')->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r['query'], 'regex(?nama_norm,   "ting+i"'));

        $this->getJson('/search?q=innova')->assertOk();
        Http::assertSent(fn (Request $r) => str_contains($r['query'], '"Toyota"'));
    }

    public function test_titik_dealer_dipakai_bila_dekat_dengan_alamatnya(): void
    {
        $this->fakeGeocoding(
            $this->geocodeResult(3.590, 98.690, ['route'], 'Jl. M.H Thamrin, Medan'),
            $this->geocodeResult(3.595, 98.691, ['car_dealer'], 'Jl. Lain, Medan'),
        );

        $this->geocode()->assertOk()->assertExactJson(['lat' => 3.595, 'lng' => 98.691]);
    }

    public function test_cabang_lain_yang_jauh_diabaikan(): void
    {
        $this->fakeGeocoding(
            $this->geocodeResult(3.590, 98.690, ['street_address'], 'Jl. M.H Thamrin No.16a, Medan'),
            $this->geocodeResult(3.600, 98.540, ['car_dealer'], 'Sei Semayang, Deli Serdang'),
        );

        $this->geocode()->assertOk()->assertExactJson(['lat' => 3.59, 'lng' => 98.69]);
    }

    public function test_rute_memakai_osrm_bila_google_gagal(): void
    {
        Http::fake([
            'routes.googleapis.com/*' => Http::response(['error' => ['message' => 'ditolak']], 403),
            'router.project-osrm.org/*' => Http::response(['code' => 'Ok', 'routes' => [[
                'distance' => 1000.4, 'duration' => 120.2,
                'geometry' => ['coordinates' => [[98.6, 3.5], [98.7, 3.6]]],
                'legs' => [['steps' => [['distance' => 10, 'name' => '', 'maneuver' => ['type' => 'arrive']]]]],
            ]]]),
        ]);

        $this->getJson('/maps/route?from_lat=3.5&from_lng=98.6&to_lat=3.6&to_lng=98.7')->assertOk()
            ->assertJson(['provider' => 'osrm', 'distance' => 1000, 'path' => [[3.5, 98.6], [3.6, 98.7]]]);
    }
}
