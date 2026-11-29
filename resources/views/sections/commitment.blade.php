@php
$commitments = [
['icon' => 'perisai', 'text' => 'Pengiriman aman dan terjaga kualitasnya'],
['icon' => 'jam', 'text' => 'Tepat waktu sesuai jadwal proyek'],
['icon' => 'kunci', 'text' => 'Armada lengkap dan terawat'],
['icon' => 'tim', 'text' => 'Tim responsif dan profesional'],
];
@endphp

<section id="komitmen" class="pwb-commit">
    <img src="{{ asset('images/commitment-bg.jpg') }}" alt="" class="pwb-commit-bg">
    <div class="pwb-commit-inner">

        <div class="pwb-commit-label">
            <span class="pwb-commit-line"></span>
            <span>Komitmen Kami</span>
        </div>

        <h2 class="pwb-commit-title">Komitmen Kami untuk Anda</h2>

        <div class="pwb-commit-grid">
            @foreach ($commitments as $item)
            <div class="pwb-commit-item">
                <div class="pwb-commit-icon">
                    @include('partials.ikon', ['n' => $item['icon']])
                </div>
                <p class="pwb-commit-text">{{ $item['text'] }}</p>
            </div>
            @endforeach
        </div>

    </div>
</section>
