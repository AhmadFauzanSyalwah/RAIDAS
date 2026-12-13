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
            'ambil' => route('beranda.ambil'),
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
                'keywords' => strtolower(
                    $subItem[0] . ' ' .
                    $kategoriLabel . ' ' .
                    ($sinonimFitur[$routeKey] ?? '')
                ),
            ];
        }
    }

    $operator = auth()->user();
    $inisial = strtoupper(mb_substr($operator->nama_operator ?? 'OP', 0, 2));
    $aktifBagian = $bagian ?? 'beranda';
    $daftarSub = $submenu[$aktifBagian] ?? [];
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

    <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-database-compat.js"></script>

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

        /* Animasi masuk & keluar halaman */
        @keyframes halamanMasuk {
            from {
                opacity: 0.45;
                transform: translateY(6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        html.halaman-siap main#isi {
            animation: halamanMasuk 220ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        html.halaman-siap .app .sub {
            animation: halamanMasuk 180ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        html.halaman-keluar main#isi,
        html.halaman-keluar .app .sub {
            opacity: 0.35 !important;
            transform: translateY(-4px) !important;
            transition:
                opacity 120ms ease-out,
                transform 120ms ease-out !important;
        }

        /* Animasi tombol */
        @keyframes tombolPencetPulse {
            0% {
                transform: scale(0.94);
            }
            65% {
                transform: scale(0.985);
            }
            100% {
                transform: scale(1);
            }
        }

        main#isi button:not(.tema-toggle):not([data-muat-ulang]):not(.ic),
        main#isi .btn,
        main#isi a.btn,
        main#isi input[type="submit"],
        main#isi input[type="button"] {
            transition:
                transform 150ms cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 180ms ease,
                background-color 180ms ease,
                filter 180ms ease;
        }

        main#isi button:not(.tema-toggle):not([data-muat-ulang]):not(.ic):active,
        main#isi .btn:active,
        main#isi a.btn:active,
        main#isi input[type="submit"]:active,
        main#isi input[type="button"]:active {
            transform: scale(0.94) !important;
            filter: brightness(0.95);
        }

        main#isi .tombol-dipencet {
            animation: tombolPencetPulse 210ms cubic-bezier(0.22, 1, 0.36, 1);
            filter: brightness(0.96);
        }

        /* Animasi loading logo RAIDAS */
        @keyframes logoLoading1000ms {
            0% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.84);
            }
            25% {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1.04);
            }
            75% {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
            100% {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.92);
            }
        }

        .raidas-btn-loader {
            position: fixed;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            z-index: 980;
            pointer-events: none;
            background: none !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }

        .raidas-btn-loader[hidden] {
            display: none;
        }

        .raidas-btn-loader.is-aktif {
            animation: logoLoading1000ms 1000ms cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        .raidas-btn-loader img {
            width: 200px;
            height: auto;
            max-height: 260px;
            object-fit: contain;
            display: block;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        html[data-theme="light"] .raidas-btn-loader img {
            filter: brightness(0) saturate(100%) invert(18%) sepia(92%) saturate(2868%) hue-rotate(217deg) brightness(94%) contrast(96%);
        }

        /* Animasi perpindahan tema */
        html.tema-animasi,
        html.tema-animasi body,
        html.tema-animasi .app,
        html.tema-animasi .app .rail,
        html.tema-animasi .app .rail a:not(.logo-link),
        html.tema-animasi .app .rail .rail-logout-btn,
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

        /* Layout rail: menu di atas, tombol keluar di bawah pengaturan */
        .app .rail {
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
            min-height: 100vh;
        }

        .app .rail .rail-top {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            width: 100%;
        }

        .app .rail .rail-bottom {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
            padding-top: 12px;
            margin-top: auto;
        }

        .app .rail .rail-logout-form {
            margin: 0;
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .app .rail .rail-logout-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            width: 100%;
            padding: 8px 4px;
            border: none;
            border-radius: 12px;
            background: transparent;
            color: #ffffff;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition:
                transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 180ms ease,
                color 180ms ease;
        }

        .app .rail .rail-logout-btn:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }

        .app .rail .rail-logout-btn i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: #ffffff;
            color: #2558d8;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
        }

        /* Logo sidebar */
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

        /* Hover sidebar */
        .app .rail a:not(.logo-link) {
            transition:
                transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 180ms ease,
                color 180ms ease,
                box-shadow 180ms ease;
        }

        .app .rail a:not(.logo-link) i,
        .app .rail a:not(.logo-link) svg {
            transition:
                transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1),
                color 180ms ease;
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

        .app .sub nav a:not([aria-current="page"]) {
            transition:
                transform 170ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 170ms ease,
                color 170ms ease,
                padding-left 170ms ease;
        }

        .app .sub nav a:not([aria-current="page"]):hover {
            transform: translateX(3px);
            background: rgba(59, 130, 246, 0.18);
            color: #eff6ff;
        }

        .top .ic {
            transition:
                transform 160ms ease,
                background-color 180ms ease,
                border-color 180ms ease,
                box-shadow 180ms ease;
        }

        .top .ic:hover {
            transform: translateY(-1px);
            border-color: rgba(96, 165, 250, 0.55);
            background: rgba(59, 130, 246, 0.18);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
        }

        /* Dropdown pencarian */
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

        /* Tombol tema */
        .top .tema-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 48px;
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
            width: 70px;
            height: 38px;
            padding: 3px;
            border-radius: 999px;
            background: rgba(30, 41, 59, 0.92);
            transition: background-color 480ms ease;
        }

        .tema-toggle__thumb {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 999px;
            background: #1e293b;
            color: #f8fafc;
            transform: translateX(32px);
            transition:
                transform 520ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 450ms ease,
                color 450ms ease;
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
            width: 19px;
            height: 19px;
        }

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

        .top .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .top .user-badge .avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
        }

        /* Mode terang: sidebar */
        html[data-theme="light"] .app .rail {
            background: linear-gradient(180deg, #2f6cf0 0%, #2558d8 100%) !important;
            border-right-color: #1d4ed8 !important;
            color: #ffffff !important;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link),
        html[data-theme="light"] .app .rail a:not(.logo-link) span,
        html[data-theme="light"] .app .rail .rail-logout-btn,
        html[data-theme="light"] .app .rail .rail-logout-btn span {
            color: #ffffff !important;
            opacity: 1 !important;
            visibility: visible !important;
            font-weight: 600;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link):hover,
        html[data-theme="light"] .app .rail .rail-logout-btn:hover {
            background: rgba(255, 255, 255, 0.14) !important;
            color: #ffffff !important;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"],
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"]:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            transform: none !important;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.24);
        }

        html[data-theme="light"] .app .rail a:not(.logo-link) i,
        html[data-theme="light"] .app .rail .rail-logout-btn i {
            background: #ffffff !important;
            color: #2558d8 !important;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
            opacity: 1 !important;
            visibility: visible !important;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link) i svg,
        html[data-theme="light"] .app .rail .rail-logout-btn i svg {
            color: #2558d8 !important;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link):hover i,
        html[data-theme="light"] .app .rail .rail-logout-btn:hover i {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"] i,
        html[data-theme="light"] .app .rail a:not(.logo-link)[aria-current="page"]:hover i {
            background: #ffffff !important;
            color: #1d4ed8 !important;
            transform: none !important;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.22);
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

        html[data-theme="light"] .app .sub nav a:not([aria-current="page"]):hover {
            background: #a4cbfc !important;
            color: #07136b !important;
            transform: translateX(3px);
        }

        html[data-theme="light"] .app .sub nav a[aria-current="page"],
        html[data-theme="light"] .app .sub nav a[aria-current="page"]:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            transform: none !important;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.24);
        }

        /* Mode terang: konten */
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

        html[data-theme="light"] main button:not(.tema-toggle):not([data-muat-ulang]):not(.ic),
        html[data-theme="light"] main .btn,
        html[data-theme="light"] main a.btn,
        html[data-theme="light"] main input[type="submit"],
        html[data-theme="light"] main input[type="button"],
        html[data-theme="light"] .c button:not(.tema-toggle):not([data-muat-ulang]):not(.ic),
        html[data-theme="light"] .c .btn,
        html[data-theme="light"] .c a.btn,
        html[data-theme="light"] .box button:not(.tema-toggle):not([data-muat-ulang]):not(.ic),
        html[data-theme="light"] .box .btn,
        html[data-theme="light"] .box a.btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
        }

        html[data-theme="light"] main button:not(.tema-toggle):not([data-muat-ulang]):not(.ic):hover,
        html[data-theme="light"] main .btn:hover,
        html[data-theme="light"] main a.btn:hover,
        html[data-theme="light"] main input[type="submit"]:hover,
        html[data-theme="light"] main input[type="button"]:hover,
        html[data-theme="light"] .c button:not(.tema-toggle):not([data-muat-ulang]):not(.ic):hover,
        html[data-theme="light"] .c .btn:hover,
        html[data-theme="light"] .c a.btn:hover,
        html[data-theme="light"] .box button:not(.tema-toggle):not([data-muat-ulang]):not(.ic):hover,
        html[data-theme="light"] .box .btn:hover,
        html[data-theme="light"] .box a.btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
    </style>
</head>
<body>
    <div class="raidas-btn-loader" data-btn-loader hidden aria-hidden="true">
        <img src="{{ asset('images/logoraidasASLI.png') }}" alt="">
    </div>

    <div class="app">
        <aside class="rail" aria-label="Navigasi utama">
            <div class="rail-top">
                <a class="logo-link" href="{{ route('beranda') }}" aria-label="Beranda RAIDAS">
                    <img class="logo" src="{{ asset('images/logoraidasASLI.png') }}" alt="Logo RAIDAS">
                </a>

                @foreach ($rel as [$key, $label, $icon, $routes])
                    @php
                        $isActive = in_array(\Illuminate\Support\Facades\Route::currentRouteName(), $routes, true)
                            || ($aktifBagian === $key);
                    @endphp
                    <a
                        href="{{ route($key) }}"
                        @if ($isActive) aria-current="page" @endif
                    >
                        <i>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="4"></circle>
                            </svg>
                        </i>
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </div>

            <div class="rail-bottom">
                <form class="rail-logout-form" method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="rail-logout-btn" type="submit" title="Keluar">
                        <i>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                        </i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        @if (!empty($daftarSub))
            <aside class="sub" aria-label="Submenu {{ $menuLabels[$aktifBagian] ?? $judul }}">
                <h2>{{ $menuLabels[$aktifBagian] ?? $judul }}</h2>
                <p>{{ $ket ?? '' }}</p>
                <nav>
                    @foreach ($daftarSub as [$subLabel, $subUrl, $subRouteName])
                        <a
                            href="{{ $subUrl }}"
                            @if (\Illuminate\Support\Facades\Route::currentRouteName() === $subRouteName) aria-current="page" @endif
                        >
                            <span>{{ $subLabel }}</span>
                        </a>
                    @endforeach
                </nav>
            </aside>
        @endif

        <div class="main-wrap">
            <header class="top">
                <div class="srch">
                    <input
                        type="search"
                        placeholder="Cari fitur menu..."
                        aria-label="Cari fitur menu"
                        data-cari-fitur
                        autocomplete="off"
                    >
                    <div class="srch-hasil" data-hasil-fitur hidden></div>
                </div>

                <div class="top-actions" style="display:flex;align-items:center;gap:10px;">
                    <button
                        type="button"
                        class="tema-toggle"
                        data-ganti-tema
                        aria-label="Ganti tema"
                        title="Ganti tema"
                    >
                        <span class="tema-toggle__track">
                            <span class="tema-toggle__thumb">
                                <svg class="ikon-matahari" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="5"></circle>
                                    <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"></path>
                                </svg>
                                <svg class="ikon-bulan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                </svg>
                            </span>
                        </span>
                    </button>

                    <button type="button" class="ic" data-muat-ulang title="Muat ulang" aria-label="Muat ulang">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 12a9 9 0 1 1-2.64-6.36"></path>
                            <polyline points="21 3 21 9 15 9"></polyline>
                        </svg>
                    </button>

                    <div class="user-badge" title="{{ $operator->nama_operator ?? 'Operator RAIDAS' }}">
                        <span class="avatar">{{ $inisial }}</span>
                        <span>{{ $operator->nama_operator ?? 'Operator RAIDAS' }}</span>
                    </div>
                </div>
            </header>

            <main id="isi">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        document.documentElement.classList.add('halaman-siap');

        document.addEventListener('DOMContentLoaded', () => {
            const inputCari = document.querySelector('[data-cari-fitur]');
            const kotakHasil = document.querySelector('[data-hasil-fitur]');
            const fiturList = Array.isArray(window.RAIDAS_FITUR) ? window.RAIDAS_FITUR : [];

            const renderHasil = (q) => {
                if (!kotakHasil) return;
                const kata = (q || '').trim().toLowerCase();
                if (!kata) {
                    kotakHasil.hidden = true;
                    kotakHasil.innerHTML = '';
                    return;
                }

                const cocok = fiturList.filter((item) =>
                    (item.judul && item.judul.toLowerCase().includes(kata)) ||
                    (item.kategori && item.kategori.toLowerCase().includes(kata)) ||
                    (item.keywords && item.keywords.includes(kata))
                );

                if (!cocok.length) {
                    kotakHasil.innerHTML = '<div class="srch-hasil__kosong">Fitur tidak ditemukan.</div>';
                    kotakHasil.hidden = false;
                    return;
                }

                kotakHasil.innerHTML = cocok.map((item) => `
                    <button type="button" class="srch-hasil__item" data-url="${item.url}">
                        <span class="srch-hasil__judul">${item.judul}</span>
                        <span class="srch-hasil__tag">${item.kategori}</span>
                    </button>
                `).join('');
                kotakHasil.hidden = false;
            };

            if (inputCari) {
                inputCari.addEventListener('input', (e) => renderHasil(e.target.value));
                inputCari.addEventListener('focus', (e) => renderHasil(e.target.value));
            }

            if (kotakHasil) {
                kotakHasil.addEventListener('click', (e) => {
                    const btn = e.target.closest('.srch-hasil__item');
                    if (btn && btn.dataset.url) {
                        window.location.href = btn.dataset.url;
                    }
                });
            }

            document.addEventListener('click', (e) => {
                if (kotakHasil && !e.target.closest('.srch')) {
                    kotakHasil.hidden = true;
                }

                const toggleTema = e.target.closest('[data-ganti-tema]');
                if (toggleTema) {
                    document.documentElement.classList.add('tema-animasi');
                    const sekarang = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
                    document.documentElement.dataset.theme = sekarang;
                    try {
                        localStorage.setItem('raidas-tema', sekarang);
                    } catch (err) {}
                    window.setTimeout(() => {
                        document.documentElement.classList.remove('tema-animasi');
                    }, 620);
                }

                if (e.target.closest('[data-muat-ulang]')) {
                    window.location.reload();
                }
            });
        });
    </script>
</body>
</html>