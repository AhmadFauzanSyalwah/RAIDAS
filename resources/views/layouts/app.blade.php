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
        ['database', 'Riwayat', 'clock', ['database', 'database.waktu']],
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

        'database' => [
            ['Riwayat Pemantauan', route('database'), 'database'],
            ['Waktu Pencatatan', route('database.waktu'), 'database.waktu'],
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
                    action="{{ route('database') }}"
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

</body>
</html>