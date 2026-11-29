<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Penanda di Peta Armada: SPBU, gudang, dll. */
class TitikPenting extends Model
{
    protected $table = 'titik_penting';

    protected $fillable = ['nama', 'jenis', 'lat', 'lng'];

    protected $casts = ['lat' => 'float', 'lng' => 'float'];

    /** jenis => [label, ikon FontAwesome, warna] */
    public const JENIS = [
        'spbu'    => ['SPBU', 'fa-gas-pump', '#d32a26'],
        'gudang'  => ['Gudang', 'fa-warehouse', '#1453ae'],
        'lainnya' => ['Lainnya', 'fa-location-dot', '#7c3aed'],
    ];

    public function keArray(): array
    {
        [$label, $ikon, $warna] = self::JENIS[$this->jenis] ?? self::JENIS['lainnya'];

        return [
            'id'    => $this->id,
            'nama'  => $this->nama,
            'jenis' => $this->jenis,
            'label' => $label,
            'ikon'  => $ikon,
            'warna' => $warna,
            'lat'   => $this->lat,
            'lng'   => $this->lng,
        ];
    }
}
