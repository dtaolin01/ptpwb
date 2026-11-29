{{-- Video company profile 60 detik (format tegak 9:16) --}}
<section id="video-profil" class="pwb-video">
    <div class="pwb-video-inner">

        <div class="pwb-video-text">
            <div class="pwb-label pwb-label-light">
                <span class="pwb-label-line"></span>
                <span>Video Profil</span>
            </div>

            <h2 class="pwb-video-title">
                Kenali PWB
                <span>dalam 60 Detik</span>
            </h2>

            <p class="pwb-video-desc">
                Distributor resmi semen Conch di Kalimantan Timur, didukung armada sendiri,
                layanan angkutan barang, dan towing dari Samarinda.
            </p>

            <ul class="pwb-video-points">
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                    Distributor Semen Conch
                </li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                    30+ unit armada tronton &amp; engkel
                </li>
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                    Tepat waktu &amp; terpantau GPS
                </li>
            </ul>

            <a href="{{ route('contact') }}" class="pwb-btn pwb-btn-red">
                Hubungi Kami
                <svg class="pwb-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h18M15 6l6 6-6 6"/></svg>
            </a>
        </div>

        <div class="pwb-video-frame">
            <div class="pwb-video-phone">
                <video id="pwb-video-player"
                       src="{{ asset('videos/pwb-profil.mp4') }}?v={{ filemtime(public_path('videos/pwb-profil.mp4')) }}"
                       poster="{{ asset('videos/pwb-profil-poster.jpg') }}"
                       preload="none" playsinline
                       aria-label="Video profil PT Putra Wijaya Berjaya"></video>
                <button type="button" class="pwb-video-play" aria-label="Putar video profil">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
                </button>
            </div>
        </div>

    </div>
</section>

@push('scripts')
<script>
    (function () {
        var v = document.getElementById('pwb-video-player');
        if (!v) return;
        var tombol = v.parentElement.querySelector('.pwb-video-play');
        function perbarui() {
            v.parentElement.classList.toggle('sedang-main', !v.paused);
            if (!v.paused) v.controls = true;   // kontrol bawaan muncul setelah video mulai diputar
        }
        tombol.addEventListener('click', function () { v.play(); });
        v.addEventListener('play', perbarui);
        v.addEventListener('pause', perbarui);
        v.addEventListener('ended', perbarui);
        // Video berhenti sendiri bila digulir keluar layar
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (e) {
                if (!e[0].isIntersecting && !v.paused) v.pause();
            }, { threshold: 0.15 }).observe(v);
        }
    })();
</script>
@endpush
