@php
    $firebase = app(\App\Services\FirebaseClient::class)->configured();
    $terbaruWaktu = \App\Models\Pemantauan::max('waktu_pemantauan');

    $boot = [
        'firebase' => $firebase ? config('firebase.web') : null,
        'deviceKey' => config('raidas.device_key'),
        'timezone' => config('app.timezone'),
        'ambang' => config('raidas.ambang'),
        'intervalMenit' => config('raidas.interval_menit'),
        'tungguDetik' => config('raidas.tunggu_permintaan_detik'),
        'lastAt' => $terbaruWaktu
            ? \Illuminate\Support\Carbon::parse($terbaruWaktu)->timestamp
            : null,
        'url' => [
            'token' => route('firebase.token'),
            'ambil' => route('kontrol.ambil'),
            'led' => route('kontrol.led'),
            'interval' => route('kontrol.interval'),
        ],
    ];

    // Menu utama
    $rel = [
        ['beranda', 'Beranda', 'home', ['beranda', 'pratinjau', 'visual', 'peringatan']],
        ['air', 'Air', 'drop', ['air', 'air.kekeruhan']],
        ['cahaya', 'Cahaya', 'bulb', ['cahaya', 'led']],
        ['kamera', 'Kamera', 'cam', ['kamera', 'kamera.ambil', 'kamera.penumpukan']],
        ['riwayat', 'Riwayat', 'clock', ['riwayat', 'riwayat.waktu']],
        ['perangkat', 'Perangkat', 'iot', ['perangkat', 'perangkat.konektivitas']],
        ['pengaturan', 'Pengaturan', 'set', ['pengaturan', 'pengaturan.pengguna']],
    ];

    // Submenu
    $submenu = [
        'beranda' => [
            ['Kondisi Saluran', route('beranda'), 'beranda'],
            ['Pratinjau Visual', route('pratinjau'), 'pratinjau'],
            ['Visual Terkini', route('visual'), 'visual'],
            ['Peringatan Dini', route('peringatan'), 'peringatan'],
        ],

        'air' => [
            ['Ketinggian Air', route('air'), 'air'],
            ['Kekeruhan Air', route('air.kekeruhan'), 'air.kekeruhan'],
        ],

        'cahaya' => [
            ['Kondisi Cahaya', route('cahaya'), 'cahaya'],
            ['Kontrol LED', route('led'), 'led'],
        ],

        'kamera' => [
            ['Visual Terkini', route('kamera'), 'kamera'],
            ['Ambil Gambar', route('kamera.ambil'), 'kamera.ambil'],
            ['Penumpukan Sampah', route('kamera.penumpukan'), 'kamera.penumpukan'],
        ],

        'riwayat' => [
            ['Riwayat Pemantauan', route('riwayat'), 'riwayat'],
            ['Waktu Pencatatan', route('riwayat.waktu'), 'riwayat.waktu'],
        ],

        'perangkat' => [
            ['Status Perangkat', route('perangkat'), 'perangkat'],
            ['Konektivitas', route('perangkat.konektivitas'), 'perangkat.konektivitas'],
        ],

        'pengaturan' => [
            ['Interval Data', route('pengaturan'), 'pengaturan'],
            ['Pengguna', route('pengaturan.pengguna'), 'pengaturan.pengguna'],
        ],
    ];

    $operator = auth()->user();
    $inisial = strtoupper(mb_substr($operator->nama_operator, 0, 2));
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $judul }} | RAIDAS</title>

    <link rel="icon" href="{{ asset('images/raidas-logo.png') }}" type="image/png">

    <script>
        try {
            var t = localStorage.getItem('raidas-tema') ||
                (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            document.documentElement.dataset.theme = t;
        } catch (e) {}
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:ital,wght@0,600;0,700;1,700&display=swap"
    >

    @vite(['resources/css/raidas.css', 'resources/js/raidas.js'])

    <script>
        window.RAIDAS = {{ \Illuminate\Support\Js::from($boot) }};
    </script>
</head>

<body>

    <a class="skip" href="#isi">Lewati ke konten</a>

    <div class="app">

        {{-- MENU UTAMA --}}
        <nav class="rail" aria-label="Menu utama">

            <img
                class="logo"
                src="{{ asset('images/raidas-logo.png') }}"
                alt="RAIDAS"
                width="52"
                height="88"
            >

            @foreach ($rel as [$rute, $label, $ikon, $cocok])
                <a
                    href="{{ route($rute) }}"
                    @if (request()->routeIs(...$cocok))
                        aria-current="page"
                    @endif
                >
                    <i>
                        @include('partials.ikon', ['n' => $ikon])
                    </i>

                    {{ $label }}
                </a>
            @endforeach

        </nav>

        {{-- SUBMENU --}}
        <aside class="sub">

            <h2>Drainase Cerdas</h2>
            <p>Monitoring Saluran Anda</p>

            <nav aria-label="Submenu {{ $judul }}">

                @foreach ($submenu[$bagian] as $item)
                    <a
                        href="{{ $item[1] }}"
                        @if (($item[2] ?? null) && request()->routeIs($item[2]))
                            aria-current="page"
                        @endif
                    >
                        {{ $item[0] }}
                    </a>
                @endforeach

            </nav>

        </aside>

        {{-- KONTEN --}}
        <main id="isi">

            <div class="top">

                <form
                    class="srch"
                    action="{{ route('riwayat') }}"
                    method="get"
                    role="search"
                >
                    <input
                        name="q"
                        type="search"
                        aria-label="Cari riwayat berdasarkan status atau sumber"
                        placeholder="Cari status atau sumber"
                        value="{{ request('q') }}"
                    >

                    <button type="submit" aria-label="Cari">
                        @include('partials.ikon', ['n' => 'q'])
                    </button>
                </form>

                <button
                    class="ic"
                    type="button"
                    data-muat-ulang
                    aria-label="Muat ulang halaman"
                >
                    @include('partials.ikon', ['n' => 'ref'])
                </button>

                <a
                    class="ic"
                    href="{{ route('peringatan') }}"
                    aria-label="Peringatan dini"
                >
                    @include('partials.ikon', ['n' => 'bell'])
                </a>

                <div class="av">

                    <i aria-hidden="true">{{ $inisial }}</i>

                    {{ $operator->nama_operator }}

                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>

                </div>

            </div>

            <div id="banner" class="banner" role="status" hidden></div>

            <div class="hd">
                <h1>{{ $judul }}</h1>
                <span>{{ $ket }}</span>
            </div>

            @yield('content')

        </main>

    </div>

    {{-- Overlay loading logo RAIDAS khusus pindah menu sidebar utama --}}
    <div id="page-nav-loader" class="page-nav-loader" aria-hidden="true">
        <div class="page-nav-loader__box">
            <img src="{{ asset('images/raidas-logo2.png') }}" alt="RAIDAS" class="page-nav-loader__logo">
            <span class="page-nav-loader__bar"><i></i></span>
            <span class="page-nav-loader__text">Memuat halaman...</span>
        </div>
    </div>

    <script>
        (function () {
            // Durasi total perpindahan menu sidebar (sekitar 500 ms)
            var SIDEBAR_NAV_MS = 500;
            var NAV_FADE_MS = 160;

            function initSidebarPageTransitionLoader() {
                var loader = document.getElementById('page-nav-loader');
                if (!loader) return;

                loader.style.setProperty('--nav-fade', NAV_FADE_MS + 'ms');
                var navigating = false;

                function showLoader() {
                    loader.classList.add('is-active');
                    loader.setAttribute('aria-hidden', 'false');
                }

                function hideLoader() {
                    navigating = false;
                    loader.classList.remove('is-active');
                    loader.setAttribute('aria-hidden', 'true');
                }

                document.addEventListener('click', function (e) {
                    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                        return;
                    }

                    // Hanya aktif untuk tautan di menu utama sidebar (.rail a[href])
                    var link = e.target.closest ? e.target.closest('nav.rail a[href]') : null;
                    if (!link) return;

                    var href = link.getAttribute('href');
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.hasAttribute('download')) {
                        return;
                    }

                    if (link.target && link.target.toLowerCase() === '_blank') {
                        return;
                    }

                    try {
                        var targetUrl = new URL(link.href, window.location.href);
                        if (targetUrl.origin !== window.location.origin) {
                            return;
                        }
                        if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
                            return;
                        }

                        e.preventDefault();
                        if (navigating) return;
                        navigating = true;
                        showLoader();

                        setTimeout(function () {
                            window.location.href = targetUrl.href;
                        }, SIDEBAR_NAV_MS);
                    } catch (err) {
                        return;
                    }
                });

                window.addEventListener('pageshow', function () {
                    hideLoader();
                });

                window.addEventListener('load', function () {
                    hideLoader();
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSidebarPageTransitionLoader);
            } else {
                initSidebarPageTransitionLoader();
            }
        })();
    </script>

</body>
</html>