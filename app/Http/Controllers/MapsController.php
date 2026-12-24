<?php

namespace App\Http\Controllers;

use App\Services\GoogleMapsService;
use Illuminate\Http\Request;

class MapsController extends Controller
{
    public function index()
    {
        return view('maps');
    }

    public function showroomDetail(Request $request)
    {
        $nama = $request->input('nama');
        return view('maps-detail', ['showroomName' => $nama]);
    }

    // Semua showroom (hasil SPARQL dari ShowroomController) ditambah koordinatnya
    public function showrooms(ShowroomController $showroomController, GoogleMapsService $maps)
    {
        // Pemuatan pertama meng-geocode semua alamat; berikutnya dari cache.
        set_time_limit(120);

        $response = $showroomController->search(new Request());
        $showrooms = $response->getData(true);

        if (! $response->isOk() || ! array_is_list($showrooms)) {
            return $response;
        }

        $coordinates = $maps->locateShowrooms(array_map(fn ($s) => [
            'nama' => $s['nama']['value'] ?? '',
            'alamat' => $s['alamat']['value'] ?? '',
            'lokasi' => $s['lokasi']['value'] ?? '',
        ], $showrooms));

        foreach ($showrooms as $i => $showroom) {
            $showrooms[$i]['coordinates'] = $coordinates[$i];
        }

        return response()->json($showrooms);
    }

    // Koordinat satu showroom (nama + alamat + lokasi) atau alamat bebas (alamat saja)
    public function geocode(Request $request, GoogleMapsService $maps)
    {
        $data = $request->validate([
            'nama' => 'nullable|string|max:200',
            'alamat' => 'required|string|max:300',
            'lokasi' => 'nullable|string|max:100',
        ]);

        $location = empty($data['nama'])
            ? $maps->locateAddress($data['alamat'])
            : $maps->locateShowrooms([[
                'nama' => $data['nama'],
                'alamat' => $data['alamat'],
                'lokasi' => $data['lokasi'] ?? '',
            ]])[0];

        return $location
            ? response()->json($location)
            : response()->json(['error' => 'Lokasi tidak ditemukan'], 404);
    }

    public function route(Request $request, GoogleMapsService $maps)
    {
        $data = $request->validate([
            'from_lat' => 'required|numeric|between:-90,90',
            'from_lng' => 'required|numeric|between:-180,180',
            'to_lat' => 'required|numeric|between:-90,90',
            'to_lng' => 'required|numeric|between:-180,180',
        ]);

        $route = $maps->route(
            ['lat' => (float) $data['from_lat'], 'lng' => (float) $data['from_lng']],
            ['lat' => (float) $data['to_lat'], 'lng' => (float) $data['to_lng']],
        );

        return $route
            ? response()->json($route)
            : response()->json(['error' => 'Rute tidak ditemukan'], 502);
    }
}
