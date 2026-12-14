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
            'pengaduanData' => route('pengaduan.data'),
        ],
    ];

    $rel = [
        ['beranda', 'Beranda', 'home', ['beranda', 'pratinjau', 'visual', 'peringatan']],
        ['air', 'Air', 'drop', ['air', 'air.kekeruhan']],
        ['cahaya', 'Cahaya', 'bulb', ['cahaya', 'led']],
        ['kamera', 'Kamera', 'cam', ['kamera', 'kamera.ambil', 'kamera.penumpukan']],
        ['riwayat', 'Riwayat', 'clock', ['riwayat', 'riwayat.waktu', 'riwayat.grafik']],
        ['perangkat', 'Perangkat', 'iot', ['perangkat', 'perangkat.konektivitas']],
        ['pengaturan', 'Pengaturan', 'set', ['pengaturan', 'pengaturan.pengguna']],
    ];

    $submenu = [
        'pengaduan' => [
            ['Riwayat Pelaporan', route('pengaduan'), 'pengaduan'],
        ],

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
            ['Riwayat Grafik', route('riwayat.grafik'), 'riwayat.grafik'],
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

    $menuLabels = collect($rel)->mapWithKeys(fn ($item) => [$item[0] => $item[1]])->all();
    $menuLabels['pengaduan'] = 'Pelaporan';

    $sinonimFitur = [
        'pengaduan' => 'pelaporan warga laporan masyarakat sampah drainase banjir mobile',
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
        'riwayat.grafik' => 'riwayat grafik tren harian ketinggian air kekeruhan chart',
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
    $aktifBagian = $bagian ?? (request()->routeIs('pengaduan') ? 'pengaduan' : 'beranda');
    $daftarSub = $submenu[$aktifBagian] ?? [];
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $judul ?? 'Pelaporan' }} | RAIDAS</title>

    <link rel="icon" href="{{ asset('images/logoraidasASLI.png') }}" type="image/png">

    <script>
        try {
            var t = localStorage.getItem('raidas-tema') || 'light';
            document.documentElement.dataset.theme = t;
        } catch (e) {
            document.documentElement.dataset.theme = 'light';
        }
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
        html.tema-animasi .tema-toggle,
        html.tema-animasi select.raidas-select,
        html.tema-animasi input.raidas-input {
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

        /* Sidebar flex column & posisi Pelaporan + tombol Keluar di bawah */
        .app .rail {
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
        }

        .rail-bottom {
            margin-top: auto;
            padding-top: 12px;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .app .rail .rail-pengaduan-btn {
            position: relative;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 8px 4px;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            transition:
                transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 180ms ease,
                color 180ms ease,
                box-shadow 180ms ease;
        }

        .app .rail .rail-pengaduan-btn i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 999px;
            transition:
                transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1),
                background-color 180ms ease,
                color 180ms ease;
        }

        .app .rail .rail-pengaduan-btn:hover,
        .app .rail .rail-pengaduan-btn[aria-current="page"] {
            transform: translateY(-2px);
            background: rgba(59, 130, 246, 0.22);
            color: #ffffff;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.35);
        }

        /* Lingkaran merah angka di pojok kanan atas tombol Pelaporan */
        .rail-pengaduan-badge {
            position: absolute;
            top: 2px;
            right: 8px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 999px;
            background: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.5);
            z-index: 2;
        }

        .rail-pengaduan-badge[hidden] {
            display: none !important;
        }

        html[data-theme="light"] .app .rail .rail-pengaduan-btn,
        html[data-theme="light"] .app .rail .rail-pengaduan-btn span:not(.rail-pengaduan-badge) {
            color: #ffffff !important;
            opacity: 1 !important;
            visibility: visible !important;
            font-weight: 600;
        }

        html[data-theme="light"] .rail-pengaduan-badge {
            background: #ef4444 !important;
            color: #ffffff !important;
        }

        html[data-theme="light"] .app .rail .rail-pengaduan-btn i {
            background: #ffffff !important;
            color: #2558d8 !important;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
        }

        .rail-logout-form {
            width: 100%;
            margin: 0;
        }

        .app .rail .rail-logout-btn {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 8px 4px;
            border: none;
            border-radius: 12px;
            background: transparent;
            color: inherit;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition:
                transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 180ms ease,
                color 180ms ease,
                box-shadow 180ms ease;
        }

        .app .rail .rail-logout-btn i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 999px;
            transition:
                transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1),
                background-color 180ms ease,
                color 180ms ease;
        }

        .app .rail .rail-logout-btn:hover {
            transform: translateY(-2px);
            background: rgba(59, 130, 246, 0.22);
            color: #ffffff;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.35);
        }

        .app .rail .rail-logout-btn:hover i,
        .app .rail .rail-logout-btn:hover svg {
            transform: scale(1.12);
        }

        html[data-theme="light"] .app .rail .rail-logout-btn,
        html[data-theme="light"] .app .rail .rail-logout-btn span {
            color: #ffffff !important;
            opacity: 1 !important;
            visibility: visible !important;
            font-weight: 600;
        }

        html[data-theme="light"] .app .rail .rail-logout-btn i {
            background: #ffffff !important;
            color: #2558d8 !important;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.16);
            opacity: 1 !important;
            visibility: visible !important;
        }

        html[data-theme="light"] .app .rail .rail-logout-btn i svg {
            color: #2558d8 !important;
        }

        html[data-theme="light"] .app .rail .rail-logout-btn:hover i {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
        }

        /* Logo sidebar R utama */
        .app .rail a.logo-link {
            display: flex !important;
            align-items: center;
            justify-content: center;
            width: 50px !important;
            height: 58px !important;
            margin: 4px auto 10px !important;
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
            width: auto !important;
            height: auto !important;
            min-width: 0 !important;
            min-height: 0 !important;
            max-width: 48px !important;
            max-height: 56px !important;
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
        .app .rail a:not(.logo-link):not(.rail-pengaduan-btn) {
            transition:
                transform 180ms cubic-bezier(0.22, 1, 0.36, 1),
                background-color 180ms ease,
                color 180ms ease,
                box-shadow 180ms ease;
        }

        .app .rail a:not(.logo-link):not(.rail-pengaduan-btn) i,
        .app .rail a:not(.logo-link):not(.rail-pengaduan-btn) svg {
            transition:
                transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1),
                color 180ms ease;
        }

        .app .rail a:not(.logo-link):not(.rail-pengaduan-btn):hover {
            transform: translateY(-2px);
            background: rgba(59, 130, 246, 0.22);
            color: #ffffff;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.35);
        }

        .app .rail a:not(.logo-link):not(.rail-pengaduan-btn):hover i,
        .app .rail a:not(.logo-link):not(.rail-pengaduan-btn):hover svg {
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
            position: relative;
            z-index: 5;
            pointer-events: auto !important;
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

        .top .tema-toggle * {
            pointer-events: none;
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

        /* Gaya dropdown & input ala RAIDAS */
        select.raidas-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            padding: 9px 36px 9px 13px;
            border-radius: 10px;
            border: 1px solid rgba(96, 165, 250, 0.38);
            background-color: rgba(15, 23, 42, 0.85);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2393c5fd' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 11px center;
            background-size: 15px 15px;
            color: #f8fafc;
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.3;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(2, 6, 23, 0.22);
        }

        select.raidas-select:hover {
            border-color: #60a5fa;
            background-color: rgba(30, 41, 59, 0.95);
        }

        select.raidas-select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
        }

        html[data-theme="light"] select.raidas-select {
            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%231d4ed8' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            border-color: #93c5fd;
            color: #07136b;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.08);
        }

        html[data-theme="light"] select.raidas-select:hover {
            border-color: #2563eb;
            background-color: #eff6ff;
        }

        input.raidas-input {
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px solid rgba(96, 165, 250, 0.35);
            background: rgba(15, 23, 42, 0.85);
            color: #f8fafc;
            font-family: inherit;
            font-size: 13px;
        }

        html[data-theme="light"] input.raidas-input {
            background: #ffffff;
            border-color: #93c5fd;
            color: #07136b;
        }

        /* Mode terang: sidebar */
        html[data-theme="light"] .app .rail {
            background: linear-gradient(180deg, #2f6cf0 0%, #2558d8 100%) !important;
            border-right-color: #1d4ed8 !important;
            color: #ffffff !important;
        }

        html[data-theme="light"] .app .rail a:not(.logo-link),
        html[data-theme="light"] .app .rail a:not(.logo-link) span:not(.rail-pengaduan-badge),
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

        html[data-theme="light"] .app .rail a:not(.logo-link):not(.rail-pengaduan-btn)[aria-current="page"],
        html[data-theme="light"] .app .rail a:not(.logo-link):not(.rail-pengaduan-btn)[aria-current="page"]:hover {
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

        html[data-theme="light"] .app .rail a:not(.logo-link):not(.rail-pengaduan-btn)[aria-current="page"] i,
        html[data-theme="light"] .app .rail a:not(.logo-link):not(.rail-pengaduan-btn)[aria-current="page"]:hover i {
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

        /* KHUSUS TAMPILAN HP (<= 719px) */
        .mobile-sidebar-close {
            display: none;
        }

        @media (max-width: 719px) {
            .top {
                display: flex !important;
                align-items: center !important;
                gap: 6px !important;
            }

            .top .srch {
                flex: 1 1 auto !important;
                width: auto !important;
                min-width: 0 !important;
                max-width: none !important;
            }

            .top .srch input {
                width: 100% !important;
                min-width: 0 !important;
                padding-left: 10px !important;
                padding-right: 8px !important;
                font-size: 13px !important;
            }

            .top .tema-toggle {
                flex-shrink: 0 !important;
                width: 36px !important;
                height: 36px !important;
                padding: 0 !important;
            }

            .top .tema-toggle__track {
                width: 36px !important;
                height: 36px !important;
                padding: 0 !important;
                justify-content: center !important;
            }

            .top .tema-toggle__thumb,
            html[data-theme="light"] .top .tema-toggle__thumb {
                transform: none !important;
                width: 30px !important;
                height: 30px !important;
            }

            .top .mobile-menu-toggle,
            .top .ic {
                flex-shrink: 0 !important;
            }

            .app .sub__head {
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 8px !important;
                width: 100% !important;
                padding-right: 4px !important;
                box-sizing: border-box !important;
            }

            .app .sub__head > div {
                min-width: 0 !important;
                flex: 1 1 auto !important;
            }

            .mobile-sidebar-close {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                width: 36px !important;
                height: 36px !important;
                padding: 0 !important;
                margin-right: 2px !important;
                flex-shrink: 0 !important;
                border-radius: 10px !important;
                border: 1px solid rgba(255, 255, 255, 0.28) !important;
                background: rgba(255, 255, 255, 0.12) !important;
                color: #ffffff !important;
                opacity: 1 !important;
                visibility: visible !important;
                cursor: pointer !important;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.24) !important;
                transition: background-color 160ms ease, transform 160ms ease;
            }

            .mobile-sidebar-close:hover,
            .mobile-sidebar-close:active {
                background: rgba(59, 130, 246, 0.45) !important;
                transform: translateX(-2px);
            }

            .mobile-sidebar-close svg {
                width: 18px !important;
                height: 18px !important;
                flex-shrink: 0 !important;
                display: block !important;
                color: #ffffff !important;
            }

            html[data-theme="light"] .mobile-sidebar-close {
                background: #1d4ed8 !important;
                border-color: #1e40af !important;
                color: #ffffff !important;
                box-shadow: 0 2px 8px rgba(29, 78, 216, 0.22) !important;
            }

            html[data-theme="light"] .mobile-sidebar-close svg {
                color: #ffffff !important;
            }
        }
    </style>
</head>
<body>

    <a class="skip" href="#isi">Lewati ke konten</a>

    <div class="app">

        {{-- BACKDROP MOBILE --}}
        <button
            type="button"
            class="mobile-nav-backdrop"
            id="mobileNavBackdrop"
            aria-label="Tutup menu navigasi"
            hidden
        ></button>

        {{-- WRAPPER SIDEBAR MOBILE --}}
        <div class="mobile-navigation" id="mobileNavigation">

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
                        src="{{ asset('images/logoraidasASLI.png') }}"
                        alt="RAIDAS"
                        width="48"
                        height="56"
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

                <div class="rail-bottom">
                    <a
                        href="{{ route('pengaduan') }}"
                        id="rail-pengaduan-alert"
                        class="rail-pengaduan-btn"
                        @if (request()->routeIs('pengaduan'))
                            aria-current="page"
                        @endif
                        title="Pelaporan"
                    >
                        <span id="rail-pengaduan-badge" class="rail-pengaduan-badge" hidden>0</span>
                        <i>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                                <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3z"></path>
                                <path d="M3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
                            </svg>
                        </i>
                        <span>Pelaporan</span>
                    </a>

                    <form class="rail-logout-form" method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="rail-logout-btn" type="submit" title="Keluar">
                            <i>
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                    <polyline points="16 17 21 12 16 7"/>
                                    <line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                            </i>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>

            </nav>

            {{-- SUBMENU --}}
            <aside class="sub">

                <div class="sub__head">
                    <div>
                        <h2>Drainase Cerdas</h2>
                        <p>Monitoring Saluran Anda</p>
                    </div>

                    {{-- TOMBOL PANAH KELUAR SIDEBAR (ATAS KANAN) --}}
                    <button
                        type="button"
                        class="mobile-sidebar-close"
                        id="mobileMenuClose"
                        aria-label="Keluar dari menu navigasi"
                        title="Keluar dari menu"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5"></path>
                            <path d="M12 19l-7-7 7-7"></path>
                        </svg>
                    </button>
                </div>

                <nav aria-label="Submenu {{ $judul ?? 'Pelaporan' }}">

                    @foreach ($submenu[$aktifBagian] ?? [] as $item)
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

        </div>

        {{-- KONTEN --}}
        <main id="isi">

            <div class="top">

                {{-- TOMBOL HAMBURGER MOBILE --}}
                <button
                    type="button"
                    class="mobile-menu-toggle"
                    id="mobileMenuToggle"
                    aria-label="Buka menu navigasi"
                    aria-controls="mobileNavigation"
                    aria-expanded="false"
                    title="Buka menu navigasi"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>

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

                <div class="av">

                    <i aria-hidden="true">{{ $inisial }}</i>

                    {{ $operator?->nama_operator }}

                </div>

            </div>

            <div id="banner" class="banner" role="status" hidden></div>

            <div class="hd">
                <h1>{{ $judul ?? 'Pelaporan' }}</h1>
                <span>{{ $ket ?? '' }}</span>
            </div>

            @yield('content')

        </main>

    </div>

    <script>
        (function () {
            var root = document.documentElement;
            var fiturList = Array.isArray(window.RAIDAS_FITUR) ? window.RAIDAS_FITUR : [];
            var inputCari = document.querySelector('.top .srch input[name="q"]');
            var kotakHasil = document.getElementById('srch-hasil');

            root.classList.add('halaman-siap');

            var tombolMenu = document.getElementById('mobileMenuToggle');
            var tombolTutupMenu = document.getElementById('mobileMenuClose');
            var navigasiMobile = document.getElementById('mobileNavigation');
            var backdropMenu = document.getElementById('mobileNavBackdrop');
            var breakpointMobile = window.matchMedia('(max-width: 719px)');

            function bukaMenu() {
                if (!tombolMenu || !navigasiMobile || !backdropMenu) return;
                if (!breakpointMobile.matches) return;

                document.body.classList.add('mobile-menu-open');

                backdropMenu.hidden = false;
                navigasiMobile.inert = false;

                tombolMenu.setAttribute('aria-expanded', 'true');
                tombolMenu.setAttribute('aria-label', 'Tutup menu navigasi');
                tombolMenu.setAttribute('title', 'Tutup menu navigasi');

                document.body.style.overflow = 'hidden';
            }

            function tutupMenu(kembalikanFokus) {
                if (!tombolMenu || !navigasiMobile || !backdropMenu) return;

                document.body.classList.remove('mobile-menu-open');

                tombolMenu.setAttribute('aria-expanded', 'false');
                tombolMenu.setAttribute('aria-label', 'Buka menu navigasi');
                tombolMenu.setAttribute('title', 'Buka menu navigasi');

                document.body.style.overflow = '';

                navigasiMobile.inert = breakpointMobile.matches;

                if (!breakpointMobile.matches) {
                    backdropMenu.hidden = true;
                } else {
                    window.setTimeout(function () {
                        if (!document.body.classList.contains('mobile-menu-open')) {
                            backdropMenu.hidden = true;
                        }
                    }, 300);
                }

                if (kembalikanFokus && breakpointMobile.matches) {
                    tombolMenu.focus();
                }
            }

            if (tombolMenu && navigasiMobile && backdropMenu) {
                navigasiMobile.inert = breakpointMobile.matches;

                tombolMenu.addEventListener('click', function () {
                    var sedangTerbuka = document.body.classList.contains('mobile-menu-open');

                    if (sedangTerbuka) {
                        tutupMenu(false);
                    } else {
                        bukaMenu();
                    }
                });

                if (tombolTutupMenu) {
                    tombolTutupMenu.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        tutupMenu(true);
                    });
                }

                backdropMenu.addEventListener('click', function () {
                    tutupMenu(true);
                });

                navigasiMobile.addEventListener('click', function (e) {
                    var link = e.target.closest ? e.target.closest('a[href]') : null;

                    if (link && breakpointMobile.matches) {
                        tutupMenu(false);
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && document.body.classList.contains('mobile-menu-open')) {
                        tutupMenu(true);
                    }
                });

                function perubahanUkuranLayar() {
                    if (breakpointMobile.matches) {
                        navigasiMobile.inert = !document.body.classList.contains('mobile-menu-open');
                    } else {
                        tutupMenu(false);
                        navigasiMobile.inert = false;
                        backdropMenu.hidden = true;
                    }
                }

                if (breakpointMobile.addEventListener) {
                    breakpointMobile.addEventListener('change', perubahanUkuranLayar);
                } else {
                    breakpointMobile.addListener(perubahanUkuranLayar);
                }
            }

            function aktifkanMasuk() {
                root.classList.remove('halaman-keluar');
                root.classList.add('halaman-siap');
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', aktifkanMasuk);
            } else {
                aktifkanMasuk();
            }

            window.addEventListener('pageshow', function () {
                aktifkanMasuk();

                if (breakpointMobile.matches && navigasiMobile) {
                    tutupMenu(false);
                }
            });

            if (inputCari && kotakHasil) {
                inputCari.addEventListener('input', function () {
                    var kata = (inputCari.value || '').trim().toLowerCase();

                    if (!kata) {
                        kotakHasil.innerHTML = '';
                        kotakHasil.hidden = true;
                        return;
                    }

                    var cocok = fiturList.filter(function (item) {
                        return (item.judul && item.judul.toLowerCase().includes(kata)) ||
                            (item.kategori && item.kategori.toLowerCase().includes(kata)) ||
                            (item.keywords && item.keywords.includes(kata));
                    });

                    if (!cocok.length) {
                        kotakHasil.innerHTML = '<div class="srch-hasil__kosong">Fitur tidak ditemukan.</div>';
                        kotakHasil.hidden = false;
                        return;
                    }

                    kotakHasil.innerHTML = cocok.map(function (item) {
                        return '<button type="button" class="srch-hasil__item" data-url="' + item.url + '">' +
                            '<span class="srch-hasil__judul">' + item.judul + '</span>' +
                            '<span class="srch-hasil__tag">' + item.kategori + '</span>' +
                            '</button>';
                    }).join('');
                    kotakHasil.hidden = false;
                });

                kotakHasil.addEventListener('click', function (e) {
                    var btn = e.target.closest ? e.target.closest('.srch-hasil__item') : null;
                    if (btn && btn.dataset.url) {
                        window.location.href = btn.dataset.url;
                    }
                });
            }

            document.addEventListener('click', function (e) {
                if (kotakHasil && !e.target.closest('.srch')) {
                    kotakHasil.hidden = true;
                }
            });

            async function cekLaporanMasukMobile() {
                try {
                    var url = (window.RAIDAS && window.RAIDAS.url && window.RAIDAS.url.pengaduanData)
                        ? window.RAIDAS.url.pengaduanData
                        : '/pengaduan/data';
                    var res = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    var json = await res.json();
                    var jumlahMenunggu = json.summary && typeof json.summary.menunggu_count === 'number'
                        ? json.summary.menunggu_count
                        : 0;
                    var badge = document.getElementById('rail-pengaduan-badge');

                    if (badge) {
                        badge.textContent = jumlahMenunggu;
                        badge.hidden = jumlahMenunggu <= 0;
                    }
                } catch (e) {}
            }

            cekLaporanMasukMobile();
            setInterval(cekLaporanMasukMobile, 10000);
        })();
    </script>
</body>
</html>