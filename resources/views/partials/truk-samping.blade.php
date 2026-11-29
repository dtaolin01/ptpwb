{{--
    Ilustrasi samping truk per jenis armada (dipakai halaman Services).
    @include('partials.truk-samping', ['jenis' => 'ps' | 'enam' | 'tronton'])
--}}
@php
    $spek = [
        // panjang bak, tinggi bak, posisi roda belakang (x relatif bak), roda ganda?
        'ps'      => ['bak' => 150, 'tinggi' => 78,  'roda' => [118],      'ganda' => false, 'label' => '4 RODA'],
        'enam'    => ['bak' => 190, 'tinggi' => 92,  'roda' => [150],      'ganda' => true,  'label' => '6 RODA'],
        'tronton' => ['bak' => 232, 'tinggi' => 100, 'roda' => [160, 196], 'ganda' => true,  'label' => '10 RODA'],
    ][$jenis ?? 'ps'] ?? null;
    $spek ??= ['bak' => 150, 'tinggi' => 78, 'roda' => [118], 'ganda' => false, 'label' => '4 RODA'];

    $tanah  = 206;                     // garis jalan
    $r      = 17;                      // jari-jari roda
    $kabinW = 62;
    $total  = $spek['bak'] + 6 + $kabinW;
    $x0     = (378 - $total) / 2;      // rata tengah
    $bakX   = $x0;
    $bakY   = $tanah - $r - 10 - $spek['tinggi'];
    $kabX   = $x0 + $spek['bak'] + 6;
    $kabY   = $tanah - $r - 10 - 66;
    $sasisY = $tanah - $r - 10;
@endphp
<svg class="truk-samping" viewBox="0 0 378 250" role="img" aria-label="Ilustrasi {{ $spek['label'] }}" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="langit-{{ $jenis }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#e3eefc"/>
            <stop offset="1" stop-color="#f6f9fe"/>
        </linearGradient>
    </defs>
    <rect width="378" height="250" fill="url(#langit-{{ $jenis }})"/>
    {{-- lengkung khas logo PWB --}}
    <path d="M40 120 Q189 10 338 120" fill="none" stroke="#1453ae" stroke-opacity=".08" stroke-width="14"/>
    {{-- jalan --}}
    <rect x="0" y="{{ $tanah }}" width="378" height="44" fill="#dfe6f0"/>
    <path d="M0 {{ $tanah + 22 }}h378" stroke="#ffffff" stroke-width="3" stroke-dasharray="22 16"/>

    {{-- sasis --}}
    <rect x="{{ $bakX }}" y="{{ $sasisY }}" width="{{ $total }}" height="8" rx="2" fill="#2b3446"/>

    {{-- bak / box --}}
    <rect x="{{ $bakX }}" y="{{ $bakY }}" width="{{ $spek['bak'] }}" height="{{ $spek['tinggi'] }}" rx="5" fill="#1453ae"/>
    <rect x="{{ $bakX }}" y="{{ $bakY + $spek['tinggi'] - 12 }}" width="{{ $spek['bak'] }}" height="12" fill="#0f3f86"/>
    <rect x="{{ $bakX }}" y="{{ $bakY + 10 }}" width="{{ $spek['bak'] }}" height="4" fill="#d32a26"/>
    <text x="{{ $bakX + $spek['bak'] / 2 }}" y="{{ $bakY + $spek['tinggi'] / 2 + 8 }}" text-anchor="middle"
          font-family="'Barlow Condensed','Arial Narrow',sans-serif" font-weight="700" font-style="italic"
          font-size="{{ $spek['tinggi'] > 90 ? 34 : 28 }}" fill="#ffffff" letter-spacing="1">PWB</text>

    {{-- kabin --}}
    <path d="M{{ $kabX }} {{ $kabY + 66 }}V{{ $kabY + 6 }}q0-6 6-6h30q8 0 13 8l11 22q2 4 2 9v27z" fill="#d32a26"/>
    <path d="M{{ $kabX + 36 }} {{ $kabY + 8 }}h6q5 0 8 5l9 17h-23z" fill="#cfe2fb"/>
    <rect x="{{ $kabX + 8 }}" y="{{ $kabY + 8 }}" width="22" height="22" rx="3" fill="#cfe2fb"/>
    <rect x="{{ $kabX + $kabinW - 8 }}" y="{{ $kabY + 48 }}" width="8" height="6" rx="1.5" fill="#f6c915"/>
    <rect x="{{ $kabX + 4 }}" y="{{ $kabY + 38 }}" width="10" height="3" rx="1.5" fill="#a71f1c"/>

    {{-- roda: depan + belakang --}}
    @foreach (array_merge([$kabX + $kabinW - 22], array_map(fn ($rx) => $bakX + $rx, $spek['roda'])) as $i => $cx)
        @if ($i > 0 && $spek['ganda'])
            <circle cx="{{ $cx + 3 }}" cy="{{ $tanah - $r }}" r="{{ $r }}" fill="#1d2433"/>
        @endif
        <circle cx="{{ $cx }}" cy="{{ $tanah - $r }}" r="{{ $r }}" fill="#2b3446"/>
        <circle cx="{{ $cx }}" cy="{{ $tanah - $r }}" r="{{ $r * .45 }}" fill="#c9d3e3"/>
        <circle cx="{{ $cx }}" cy="{{ $tanah - $r }}" r="2.5" fill="#2b3446"/>
    @endforeach

    {{-- label jumlah roda --}}
    <rect x="14" y="14" width="{{ strlen($spek['label']) * 9 + 22 }}" height="28" rx="14" fill="#ffffff"/>
    <text x="{{ 14 + (strlen($spek['label']) * 9 + 22) / 2 }}" y="33" text-anchor="middle"
          font-family="Inter,sans-serif" font-weight="600" font-size="13" fill="#1453ae">{{ $spek['label'] }}</text>
</svg>
