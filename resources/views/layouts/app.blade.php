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

    // Katalog fitur untuk pencarian cepat berdasarkan menu & submenu sidebar
    $menuLabels = collect($rel)->mapWithKeys(fn ($item) => [$item[0] => $item[1]])->all();
    $sinonimFitur = [
        'beranda' => 'dashboard utama saluran drainase ringkasan',
        'pratinjau' => 'preview kamera visual gambar',
        'visual' => 'foto kamera terkini terbaru',
        'peringatan' => 'alarm bahaya banjir notifikasi alert',
        'air' => 'ketinggian air level cm ultrasonic tinggi',
        'air.kekeruhan' => 'kekeruhan air ntu adc jernih keruh turbiditas',
        'cahaya' => 'kondisi cahaya gelap terang lux ldr sensor',
        'led' => 'kontrol led lampu nyala mati saklar',
        'kamera' => 'kamera visual terkini foto live',
        'kamera.ambil' => 'ambil gambar jepret foto capture kamera',
        'kamera.penumpukan' => 'penumpukan sampah sumbatan penuh volume',
        'riwayat' => 'riwayat pemantauan log data tabel histori',
        'riwayat.waktu' => 'waktu pencatatan jam tanggal timestamp jadwal',
        'perangkat' => 'status perangkat esp32 iot online offline',
        'perangkat.konektivitas' => 'konektivitas wifi sinyal koneksi firebase jaringan',
        'pengaturan' => 'interval data jeda kirim waktu pengaturan',
        'pengaturan.pengguna' => 'pengguna operator akun profil admin',
    ];

    $fiturPencarian = [];
    foreach ($submenu as $bagianKey => $items) {
        $kategoriLabel = $menuLabels[$bagianKey] ?? ucfirst($bagianKey);
        foreach ($items as $subItem) {
            $routeKey = $subItem[2] ?? $bagianKey;
            $fiturPencarian[] = [
                'judul' => $subItem[0],
                'url' => $subItem[1],
                'bagian' => $bagianKey,
                'kategori' => $kategoriLabel,
                'keywords' => strtolower($subItem[0] . ' ' . $kategoriLabel . ' ' . ($sinonimFitur[$routeKey] ?? '')),
            ];
        }
    }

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

    <link rel="icon" href="{{ asset('images/logoraidasASLI.png') }}" type="image/png">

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
        window.RAIDAS_FITUR = {{ \Illuminate\Support\Js::from($fiturPencarian) }};
    </script>

    <style>
        /* Scrollbar warna biru */
        html {
            scrollbar-width: thin;
            scrollbar-color: #3b82f6 rgba(15, 23, 42, 0.35);
        }
        html[data-theme="light"] {
            scrollbar-color: #2563eb rgba(219, 234, 254, 0.75);
        }
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.35);
        }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #60a5fa 0%, #2563eb 100%);
            border-radius: 999px;
            border: 2px solid transparent;
            background-clip: content-box;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
            border: 2px solid transparent;
            background-clip: content-box;
        }
        html[data-theme="light"] ::-webkit-scrollbar-track {
            background: rgba(219, 234, 254, 0.75);
        }
        html[data-theme="light"] ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
            border: 2px solid transparent;
            background-clip: content-box;
        }
        html[data-theme="light"] ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #2563eb 0%, #1e40af 100%);
            border: 2px solid transparent;
            background-clip: content-box;
        }

        /* Animasi loading simpel cukup logo saja, lebih besar & lebih pelan */
        .page-nav-loader {
            position: fixed;
            inset: 0;
            z-index: 9990;
            display: grid;
            place-items: center;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            background: rgba(9, 13, 22, 0.65);
            transition: opacity var(--nav-fade, 550ms) ease, visibility var(--nav-fade, 550ms) ease;
        }
        .page-nav-loader.is-active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        .page-nav-loader__box {
            display: grid;
            place-items: center;
            padding: 20px;
        }
        .page-nav-loader__logo {
            display: block;
            width: 84px;
            height: auto;
            object-fit: contain;
            animation: simpleLogoFloat 2.2s ease-in-out infinite alternate;
        }
        @keyframes simpleLogoFloat {
            from { transform: translateY(4px) scale(0.98); }
            to { transform: translateY(-5px) scale(1.03); }
        }
        @media (prefers-reduced-motion: reduce) {
            .page-nav-loader,
            .page-nav-loader__logo {
                animation: none !important;
                transition: none !important;
            }
        }

        /* Animasi masuk & keluar halaman yang lebih pelan dan mengalir */
        @keyframes halamanMasuk {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        html.halaman-siap main#isi {
            animation: halamanMasuk 1100ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        html.halaman-siap .app .sub {
            animation: halamanMasuk 900ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        html.halaman-keluar main#isi,
        html.halaman-keluar .app .sub {
            opacity: 0 !important;
            transform: translateY(-14px) !important;
            transition:
                opacity 780ms cubic-bezier(0.22, 1, 0.36, 1),
                transform 780ms cubic-bezier(0.22, 1, 0.36, 1) !important;
        }

        /* Animasi perpindahan warna antar-tema */
        html.tema-animasi,
        html.tema-animasi body,
        html.tema-animasi .app,
        html.tema-animasi .app .rail,
        html.tema-animasi .app .rail a:not(.logo-link),
        html.tema-animasi .app .sub,
        html.tema-animasi .app .sub nav a,
        html.tema-animasi main,
        html.tema-animasi .top,
        html.tema-animasi .c,
        html.tema-animasi .hero,
        html.tema-animasi .box,
        html.tema-animasi table th,
        html.tema-animasi table td,
        html.tema-animasi .tema-toggle {
            transition:
                background-color 600ms cubic-bezier(0.22, 1, 0.36, 1),
                color 540ms cubic-bezier(0.22, 1, 0.36, 1),
                border-color 560ms cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 560ms cubic-bezier(0.22, 1, 0.36, 1) !important;
        }
        html.tema-animasi canvas,
        html.tema-animasi .app .rail .logo,
        html.tema-animasi .app .rail a.logo-link {
            transition: none !important;
        }

        /* Tautan & ukuran logo sidebar selalu identik di semua tema */
        .app .rail a.logo-link {
            display: flex !important;
            align-items: center;
            justify-content: center;
            width: 52px !important;
            height: 88px !important;
            margin: 0 auto 8px !important;
            padding: 0 !important;
            background: transparent !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            transform: none !important;
        }
        .app .rail a.logo-link:hover {
            background: transparent !important;
            box-shadow: none !important;
            transform: scale(1.03) !important;
        }
        .app .rail .logo {
            display: block !important;
            width: 52px !important;
            height: 88px !important;
            min-width: 52px !important;
            min-height: 88px !important;
            max-width: 52px !important;
            max-height: 88px !important;
            flex-shrink: 0 !important;
            object-fit: contain !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            opacity: 1 !important;
            visibility: visible !important;
            filter: none;
        }
        html[data-theme="light"] .app .rail .logo {
            filter: brightness(0) invert(1) drop-shadow(0 2px 6px rgba(7, 19, 107, 0.35));
        }

        /* Hover dinamis di mode gelap */
        .app .rail a:not(.logo-link) {
            transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1), background-color 180ms ease, color 180ms ease, box-shadow 180ms ease;
        }
        .app .rail a:not(.logo-link) i,
        .app .rail a:not(.logo-link) svg {
            transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1), color 180ms ease;
        }
        .app .rail a:not(.logo-link):hover {
            transform: translateY(-2px);
            background: rgba(59, 130, 246, 0.22);
            color: #ffffff;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.35);
        }
        .app .rail a:not(.logo-link):hover i,
        .app .rail a:not(.logo-link):hover svg {
            transform: scale(1.12);
        }
        .app .sub nav a {
            transition: transform 170ms cubic-bezier(0.22, 1, 0.36, 1), background-color 170ms ease, color 170ms ease, padding-left 170ms ease;
        }
        .app .sub nav a:hover {
            transform: translateX(3px);
            background: rgba(59, 130, 246, 0.18);
            color: #eff6ff;
        }
        .top .ic {
            transition: transform 160ms ease, background-color 180ms ease, border-color 180ms ease, box-shadow 180ms ease;
        }
        .top .ic:hover {
            transform: translateY(-1px);
            border-color: rgba(96, 165, 250, 0.55);
            background: rgba(59, 130, 246, 0.18);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
        }

        /* Dropdown hasil pencarian fitur sidebar */
        .top .srch {
            position: relative;
        }
        .srch-hasil {
            position: absolute;
            top: calc(100% + 6px);
            left: 0;
            right: 0;
            z-index: 60;
            max-height: 290px;
            overflow-y: auto;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: #0f172a;
            box-shadow: 0 14px 30px rgba(2, 6, 23, 0.45);
            padding: 6px;
        }
        .srch-hasil[hidden] {
            display: none;
        }
        .srch-hasil__item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            padding: 9px 11px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: #f1f5f9;
            text-align: left;
            font-size: 13px;
            cursor: pointer;
        }
        .srch-hasil__item:hover,
        .srch-hasil__item.is-active {
            background: rgba(59, 130, 246, 0.24);
            color: #ffffff;
        }
        .srch-hasil__judul {
            font-weight: 600;
        }
        .srch-hasil__tag {
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.16);
            color: #cbd5e1;
            white-space: nowrap;
        }
        .srch-hasil__kosong {
            padding: 10px 12px;
            font-size: 12.5px;
            color: #94a3b8;
        }
        html[data-theme="light"] .srch-hasil {
            background: #ffffff;
            border-color: #bfdbfe;
            box-shadow: 0 12px 26px rgba(37, 99, 235, 0.14);
        }
        html[data-theme="light"] .srch-hasil__item {
            color: #0f172a;
        }
        html[data-theme="light"] .srch-hasil__item:hover,
        html[data-theme="light"] .srch-hasil__item.is-active {
            background: #eff6ff;
            color: #1d4ed8;
        }
        html[data-theme="light"] .srch-hasil__tag {
            background: #dbeafe;
            color: #1e40af;
        }
        html[data-theme="light"] .srch-hasil__kosong {
            color: #64748b;
        }

        /* Tombol tema tanpa border luar & tanpa teks, indikator dibalik */
        .top .tema-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            padding: 0 4px;
            border: none;
            background: transparent;
            box-shadow: none;
            cursor: pointer;
            user-select: none;
        }
        .tema-toggle__track {
            position: relative;
            display: inline-flex;
            align-items: center;
            width: 44px;
            height: 24px;
            padding: 2px;
            border-radius: 999px;
            background: rgba(30, 41, 59, 0.92);
            transition: background-color 480ms ease;
        }
        .tema-toggle__thumb {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: #1e293b;
            color: #f8fafc;
            transform: translateX(20px);
            transition: transform 520ms cubic-bezier(0.22, 1, 0.36, 1), background-color 450ms ease, color 450ms ease;
        }
        html[data-theme="light"] .tema-toggle__track {
            background: #bfdbfe;
        }
        html[data-theme="light"] .tema-toggle__thumb {
            transform: translateX(0);
            background: #1d4ed8;
            color: #ffffff;
        }
        .tema-toggle__thumb svg {
            width: 12px;
            height: 12px;
        }
        /* Mode gelap: thumb di kanan -> ikon bulan; Mode terang: thumb di kiri -> ikon matahari */
        .tema-toggle .ikon-matahari {
            display: none;
        }
        .tema-toggle .ikon-bulan {
            display: block;
        }
        html[data-theme="light"] .tema-toggle .ikon-matahari {
            display: block;
        }
        html[data-theme="light"] .tema-toggle .ikon-bulan {
            display: none;
        }

        /* Mode terang: sidebar biru muda, logo putih, tulisan & ikon biru */
        html[data-theme="light"] .app .rail {
            background: linear-gradient(180deg, #7db2fc 0%, #5b9bf8 100%) !important;
            border-right-color: #3b82f6 !important;
            color: #07136b !important;
        }
        html[data-theme="light"] .app .rail a:not(.logo-link),
        html[data-theme="light"] .app .rail a:not(.logo-link) i,
        html[data-theme="light"] .app .rail a:not(.logo-link) svg,
        html[data-theme="light"] .app .rail a:not(.logo-link) span {
            color: #07136b !important;
            fill: currentColor;
            opacity: 1 !important;
            visibility: visible !important;
        }
        html[data-theme="light"] .app .rail a:not(.logo-link) {
            font-weight: 600;
        }
        html[data-theme="light"] .app .rail a:not(.logo-link):hover,
        html[data-theme="light"] .app .rail a:not(.logo-link):hover i,
        html[data-theme="light"] .app .rail a:not(.logo-link):hover svg,
        html[data-theme="light"] .app .rail a:not(.logo-link):hover span {
            background: rgba(7, 19, 107, 0.14) !important;
            color: #07136b !important;
        }
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"],
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"] i,
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"] svg,
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"] span {
            background: #1d4ed8 !important;
            color: #ffffff !important;
            box-shadow: 0 6px 14px rgba(29, 78, 216, 0.35);
        }
        html[data-theme="light"] .app .sub {
            background: linear-gradient(180deg, #c7defd 0%, #dfecfe 100%) !important;
            border-right-color: #93c5fd !important;
            color: #07136b !important;
        }
        html[data-theme="light"] .app .sub h2 {
            color: #07136b !important;
        }
        html[data-theme="light"] .app .sub p {
            color: #1e3a8a !important;
        }
        html[data-theme="light"] .app .sub nav a,
        html[data-theme="light"] .app .sub nav a i,
        html[data-theme="light"] .app .sub nav a svg {
            color: #0c2266 !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        html[data-theme="light"] .app .sub nav a:hover {
            background: #a4cbfc !important;
            color: #07136b !important;
        }
        html[data-theme="light"] .app .sub nav a[aria-current="page"] {
            background: #93c5fd !important;
            color: #07136b !important;
            font-weight: 700 !important;
        }

        /* ===== Perbaikan tampilan mode terang ===== */

        /* 1. Ikon sidebar: lingkaran putih transparan, ikon biru tua */
        html[data-theme="light"] .app .rail a:not(.logo-link) i {
            background: rgba(255, 255, 255, 0.38) !important;
            color: #07136b !important;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.55);
        }
        html[data-theme="light"] .app .rail a:not(.logo-link):hover i {
            background: rgba(255, 255, 255, 0.6) !important;
        }
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"] i {
            background: transparent !important;
            color: #ffffff !important;
            box-shadow: none;
        }

        /* 2. Kartu status utama: biru cerah, kotak kanan tetap kontras */
        html[data-theme="light"] .hero {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.25) !important;
            color: #ffffff !important;
        }
        html[data-theme="light"] .hero .box {
            background: rgba(255, 255, 255, 0.16) !important;
            border: 1px solid rgba(255, 255, 255, 0.26) !important;
            box-shadow: none !important;
            color: #ffffff !important;
        }
        html[data-theme="light"] .hero .box *,
        html[data-theme="light"] .hero .box .s,
        html[data-theme="light"] .hero .box small,
        html[data-theme="light"] .hero .box span {
            color: #ffffff !important;
        }
        html[data-theme="light"] .hero .box button,
        html[data-theme="light"] .hero .box a,
        html[data-theme="light"] .hero .box .btn,
        html[data-theme="light"] .hero button,
        html[data-theme="light"] .hero .btn {
            background: #ffffff !important;
            color: #0a198f !important;
            border: 1px solid rgba(255, 255, 255, 0.9) !important;
            font-weight: 600 !important;
        }
        html[data-theme="light"] .hero .box button:hover,
        html[data-theme="light"] .hero .box a:hover,
        html[data-theme="light"] .hero .box .btn:hover,
        html[data-theme="light"] .hero button:hover,
        html[data-theme="light"] .hero .btn:hover {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
        }

        /* 3. Kartu putih di luar hero: batas tipis dan bayangan lembut */
        html[data-theme="light"] main > .c,
        html[data-theme="light"] main > .box,
        html[data-theme="light"] .c:not(.hero) {
            background: #ffffff !important;
            border: 1px solid #dbe7fb !important;
            box-shadow: 0 2px 10px rgba(37, 99, 235, 0.07) !important;
        }

        /* 4. Kolom cari */
        html[data-theme="light"] .top .srch input {
            border-color: #93c5fd !important;
        }
        html[data-theme="light"] .top .srch button {
            background: #2563eb !important;
            color: #ffffff !important;
        }
        html[data-theme="light"] .top .srch button:hover {
            background: #1d4ed8 !important;
        }
    </style>
</head>

<body>

    <a class="skip" href="#isi">Lewati ke konten</a>

    <div class="app">

        {{-- MENU UTAMA --}}
        <nav class="rail" aria-label="Menu utama">

            <a
                href="{{ route('beranda') }}"
                class="logo-link"
                aria-label="Kembali ke Beranda"
                title="Kembali ke Beranda"
            >
                <img
                    class="logo"
                    src="{{ asset('images/raidas-logo.png') }}"
                    alt="RAIDAS"
                    width="52"
                    height="88"
                >
            </a>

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
                    autocomplete="off"
                >
                    <input
                        name="q"
                        type="search"
                        aria-label="Cari fitur atau menu sidebar"
                        placeholder="Cari fitur menu..."
                        value="{{ request('q') }}"
                    >

                    <button type="submit" aria-label="Cari">
                        @include('partials.ikon', ['n' => 'q'])
                    </button>

                    <div id="srch-hasil" class="srch-hasil" role="listbox" hidden></div>
                </form>

                <button
                    class="tema-toggle"
                    type="button"
                    data-ganti-tema
                    aria-label="Ganti tema gelap atau terang"
                    title="Ganti tema gelap atau terang"
                >
                    <span class="tema-toggle__track" aria-hidden="true">
                        <span class="tema-toggle__thumb">
                            <svg class="ikon-matahari" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="12" cy="12" r="4"></circle>
                                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                            </svg>
                            <svg class="ikon-bulan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                        </span>
                    </span>
                </button>

                <button
                    class="ic"
                    type="button"
                    data-muat-ulang
                    aria-label="Muat ulang halaman"
                    title="Muat ulang halaman"
                >
                    @include('partials.ikon', ['n' => 'ref'])
                </button>

                <a
                    class="ic"
                    href="{{ route('peringatan') }}"
                    aria-label="Peringatan dini"
                    title="Peringatan dini"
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
        </div>
    </div>

    <script>
        (function () {
            var animTimer = null;

            function triggerTemaAnimation() {
                var root = document.documentElement;
                root.classList.add('tema-animasi');

                clearTimeout(animTimer);
                animTimer = setTimeout(function () {
                    root.classList.remove('tema-animasi');
                }, 680);
            }

            document.addEventListener('click', function (e) {
                var btn = e.target.closest ? e.target.closest('[data-ganti-tema]') : null;
                if (!btn) return;
                triggerTemaAnimation();
            });

            // Animasi halus saat halaman tampil
            var root = document.documentElement;
            function aktifkanMasuk() {
                root.classList.remove('halaman-keluar');
                root.classList.add('halaman-siap');
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', aktifkanMasuk);
            } else {
                aktifkanMasuk();
            }

            // Durasi total perpindahan menu sidebar utama (sekitar 1250 ms)
            var SIDEBAR_NAV_MS = 1250;
            var NAV_FADE_MS = 550;
            var loaderEl = null;
            var navigating = false;

            function showSidebarLoader() {
                root.classList.add('halaman-keluar');
                if (loaderEl) {
                    loaderEl.classList.add('is-active');
                    loaderEl.setAttribute('aria-hidden', 'false');
                }
            }

            function hideSidebarLoader() {
                navigating = false;
                root.classList.remove('halaman-keluar');
                if (loaderEl) {
                    loaderEl.classList.remove('is-active');
                    loaderEl.setAttribute('aria-hidden', 'true');
                }
            }

            function arahkanKeFitur(targetUrlStr, pakaiLoaderUtama) {
                try {
                    var targetUrl = new URL(targetUrlStr, window.location.href);
                    if (targetUrl.origin !== window.location.origin) {
                        window.location.href = targetUrl.href;
                        return;
                    }
                    if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
                        return;
                    }
                    if (navigating) return;
                    navigating = true;

                    if (pakaiLoaderUtama) {
                        showSidebarLoader();
                        setTimeout(function () {
                            window.location.href = targetUrl.href;
                        }, SIDEBAR_NAV_MS);
                    } else {
                        root.classList.add('halaman-keluar');
                        setTimeout(function () {
                            window.location.href = targetUrl.href;
                        }, 360);
                    }
                } catch (err) {
                    window.location.href = targetUrlStr;
                }
            }

            function initSidebarPageTransitionLoader() {
                loaderEl = document.getElementById('page-nav-loader');
                if (loaderEl) {
                    loaderEl.style.setProperty('--nav-fade', NAV_FADE_MS + 'ms');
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
                        arahkanKeFitur(targetUrl.href, true);
                    } catch (err) {
                        return;
                    }
                });

                window.addEventListener('pageshow', function () {
                    hideSidebarLoader();
                    aktifkanMasuk();
                });

                window.addEventListener('load', function () {
                    hideSidebarLoader();
                });
            }

            function initPencarianFiturSidebar() {
                var form = document.querySelector('.top .srch');
                if (!form) return;

                var input = form.querySelector('input[name="q"]');
                var panel = document.getElementById('srch-hasil');
                var katalog = Array.isArray(window.RAIDAS_FITUR) ? window.RAIDAS_FITUR : [];
                if (!input || !panel) return;

                var hasilSaatIni = [];
                var indeksAktif = 0;
                var bagianAktif = '{{ $bagian }}';

                function cariFitur(teks) {
                    var q = (teks || '').trim().toLowerCase();
                    if (!q) return [];

                    var kata = q.split(/\s+/).filter(Boolean);
                    return katalog.filter(function (item) {
                        var gabungan = (item.judul + ' ' + item.kategori + ' ' + item.keywords).toLowerCase();
                        return kata.every(function (k) {
                            return gabungan.indexOf(k) !== -1;
                        });
                    });
                }

                function renderHasil(teks) {
                    var q = (teks || '').trim();
                    if (!q) {
                        hasilSaatIni = [];
                        panel.innerHTML = '';
                        panel.hidden = true;
                        return;
                    }

                    hasilSaatIni = cariFitur(q);
                    indeksAktif = 0;
                    panel.hidden = false;

                    if (!hasilSaatIni.length) {
                        panel.innerHTML = '<div class="srch-hasil__kosong">Tidak ada fitur sidebar yang cocok dengan "' +
                            q.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '"</div>';
                        return;
                    }

                    panel.innerHTML = hasilSaatIni.map(function (item, idx) {
                        var aktifClass = idx === indeksAktif ? ' is-active' : '';
                        return '<button type="button" class="srch-hasil__item' + aktifClass + '" data-srch-idx="' + idx + '">' +
                            '<span class="srch-hasil__judul">' + item.judul + '</span>' +
                            '<span class="srch-hasil__tag">' + item.kategori + '</span>' +
                            '</button>';
                    }).join('');
                }

                function pilihHasil(idx) {
                    var item = hasilSaatIni[idx];
                    if (!item) return;
                    panel.hidden = true;
                    arahkanKeFitur(item.url, item.bagian !== bagianAktif);
                }

                input.addEventListener('input', function () {
                    renderHasil(input.value);
                });

                input.addEventListener('focus', function () {
                    if (input.value.trim()) {
                        renderHasil(input.value);
                    }
                });

                input.addEventListener('keydown', function (e) {
                    if (panel.hidden || !hasilSaatIni.length) {
                        if (e.key === 'Escape') panel.hidden = true;
                        return;
                    }

                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        indeksAktif = (indeksAktif + 1) % hasilSaatIni.length;
                        renderHasil(input.value);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        indeksAktif = (indeksAktif - 1 + hasilSaatIni.length) % hasilSaatIni.length;
                        renderHasil(input.value);
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        pilihHasil(indeksAktif);
                    } else if (e.key === 'Escape') {
                        panel.hidden = true;
                    }
                });

                panel.addEventListener('click', function (e) {
                    var btn = e.target.closest ? e.target.closest('[data-srch-idx]') : null;
                    if (!btn) return;
                    pilihHasil(parseInt(btn.getAttribute('data-srch-idx'), 10));
                });

                form.addEventListener('submit', function (e) {
                    var hasil = cariFitur(input.value);
                    if (hasil.length) {
                        e.preventDefault();
                        hasilSaatIni = hasil;
                        pilihHasil(indeksAktif < hasil.length ? indeksAktif : 0);
                    }
                });

                document.addEventListener('click', function (e) {
                    if (!form.contains(e.target)) {
                        panel.hidden = true;
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    initSidebarPageTransitionLoader();
                    initPencarianFiturSidebar();
                });
            } else {
                initSidebarPageTransitionLoader();
                initPencarianFiturSidebar();
            }
        })();
    </script>

</body>
</html>