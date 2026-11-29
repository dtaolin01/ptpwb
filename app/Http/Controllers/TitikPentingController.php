<?php

namespace App\Http\Controllers;

use App\Models\TitikPenting;
use App\Support\KoordinatMaps;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Tambah / hapus titik penting (SPBU, gudang, …) di halaman Lokasi Pabrik. */
class TitikPentingController extends Controller
{
    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama'   => ['required', 'string', 'max:100'],
            'jenis'  => ['required', Rule::in(array_keys(TitikPenting::JENIS))],
            'lokasi' => ['required', 'string', 'max:2000'],
        ], [], ['lokasi' => 'link Google Maps / koordinat']);

        $titik = KoordinatMaps::dari($data['lokasi']);
        if (! $titik) {
            return back()->withInput()->withErrors(['lokasi' => 'Koordinat tidak terbaca. Tempel link dari tombol "Bagikan" di Google Maps, atau tulis seperti: -0.5525, 117.1539']);
        }

        TitikPenting::create(['nama' => $data['nama'], 'jenis' => $data['jenis'], 'lat' => $titik[0], 'lng' => $titik[1]]);

        return redirect(route('pabrik').'#titik-penting')->with('success', '"'.$data['nama'].'" ditambahkan ke Peta Armada.');
    }

    public function hapus(TitikPenting $titik)
    {
        $titik->delete();

        return redirect(route('pabrik').'#titik-penting')->with('success', '"'.$titik->nama.'" dihapus dari peta.');
    }
}
