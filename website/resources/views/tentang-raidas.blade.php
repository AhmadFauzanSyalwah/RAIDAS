<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Tentang RAIDAS | Sistem Pemantauan Saluran Drainase Cerdas</title>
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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:ital,wght@0,600;0,700;1,700&display=swap">
    @vite(['resources/css/masuk.css'])
    <style>
        :root {
            --bg: #060b14;
            --bg-elev: #0c1526;
            --line: rgba(148, 163, 184, 0.15);
            --line-strong: rgba(96, 165, 250, 0.35);
            --ink: #f1f5f9;
            --sub: #94a3b8;
            --accent: #3b82f6;
            --accent-2: #38bdf8;
            --glow: rgba(37, 99, 235, 0.22);
        }

        html[data-theme="light"] {
            --bg: #f6f9ff;
            --bg-elev: #ffffff;
            --line: rgba(30, 58, 138, 0.13);
            --line-strong: rgba(37, 99, 235, 0.35);
            --ink: #07136b;
            --sub: #334155;
            --accent: #1d4ed8;
            --accent-2: #0284c7;
            --glow: rgba(37, 99, 235, 0.14);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.7;
            overflow-x: hidden;
            transition: background-color 500ms ease, color 450ms ease;
        }

        .scroll-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 2.5px;
            width: 0%;
            z-index: 80;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            transition: width 120ms linear;
        }

        .ambient {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background:
                radial-gradient(680px 380px at 82% 8%, var(--glow), transparent 70%),
                radial-gradient(520px 340px at 12% 72%, rgba(56, 189, 248, 0.09), transparent 72%);
        }

        .container {
            position: relative;
            z-index: 1;
            max-width: 1020px;
            margin: 0 auto;
            padding: 0 24px;
        }

        header.site-hd {
            position: sticky;
            top: 0;
            z-index: 40;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            background: color-mix(in srgb, var(--bg) 82%, transparent);
            border-bottom: 1px solid var(--line);
        }

        .hd-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 66px;
            gap: 16px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--ink);
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            letter-spacing: 0.05em;
            font-size: 16px;
        }

        .brand img {
            width: 26px;
            height: 44px;
            object-fit: contain;
            transition: transform 350ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .brand:hover img {
            transform: translateY(-2px) scale(1.04);
        }

        .hd-nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .hd-nav a.anchor {
            position: relative;
            color: var(--sub);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            padding: 4px 0;
            transition: color 240ms ease;
        }

        .hd-nav a.anchor::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -2px;
            width: 100%;
            height: 1.5px;
            background: var(--accent);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .hd-nav a.anchor:hover {
            color: var(--ink);
        }

        .hd-nav a.anchor:hover::after {
            transform: scaleX(1);
        }

        .cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            background: var(--accent);
            color: #ffffff;
            transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1), background-color 240ms ease, box-shadow 240ms ease;
        }

        .cta-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -8px var(--accent);
        }

        .ghost-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 15px;
            border-radius: 9px;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            color: var(--ink);
            border: 1px solid var(--line);
            transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1), border-color 240ms ease, background-color 240ms ease;
        }

        .ghost-btn:hover {
            transform: translateY(-2px);
            border-color: var(--line-strong);
            background: color-mix(in srgb, var(--accent) 7%, transparent);
        }

        .hero {
            padding: 72px 0 58px;
            border-bottom: 1px solid var(--line);
        }

        .eyebrow {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent-2);
            margin-bottom: 14px;
        }

        h1, h2, h3 {
            margin: 0;
            font-family: 'Montserrat', sans-serif;
            letter-spacing: -0.02em;
            line-height: 1.22;
        }

        .hero h1 {
            font-size: clamp(32px, 5vw, 48px);
            font-weight: 700;
            max-width: 19ch;
        }

        .hero h1 em {
            font-style: italic;
            color: var(--accent);
        }

        .hero-lead {
            margin: 20px 0 28px;
            max-width: 66ch;
            font-size: 16px;
            color: var(--sub);
        }

        .hero-cta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 42px;
        }

        .facts {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            padding-top: 24px;
            border-top: 1px solid var(--line);
        }

        .fact-label {
            display: block;
            font-size: 11.5px;
            color: var(--sub);
            margin-bottom: 4px;
        }

        .fact-val {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--ink);
        }

        main {
            padding: 16px 0 72px;
        }

        section.band {
            padding: 52px 0;
            border-bottom: 1px solid var(--line);
        }

        section.band:last-of-type {
            border-bottom: none;
        }

        .band-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .band-top h2 {
            font-size: clamp(22px, 3vw, 28px);
            font-weight: 700;
        }

        .band-top p {
            margin: 0;
            max-width: 48ch;
            font-size: 14px;
            color: var(--sub);
        }

        .two-col {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 36px;
        }

        .col-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--line-strong);
        }

        .clean-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .clean-list li {
            position: relative;
            padding: 11px 0 11px 18px;
            border-bottom: 1px solid var(--line);
            font-size: 14.5px;
            color: var(--sub);
            transition: transform 240ms ease, color 240ms ease;
        }

        .clean-list li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 20px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
        }

        .clean-list li:hover {
            transform: translateX(4px);
            color: var(--ink);
        }

        .clean-list li strong {
            color: var(--ink);
            font-weight: 600;
        }

        .feature-rows {
            border-top: 1px solid var(--line);
        }

        .f-row {
            display: grid;
            grid-template-columns: 52px 225px 1fr;
            gap: 16px;
            padding: 20px 8px;
            border-bottom: 1px solid var(--line);
            align-items: baseline;
            transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1), background-color 280ms ease;
        }

        .f-row:hover {
            transform: translateX(6px);
            background: color-mix(in srgb, var(--accent) 4%, transparent);
        }

        .f-idx {
            font-family: 'Montserrat', sans-serif;
            font-size: 12px;
            font-weight: 700;
            color: var(--accent-2);
        }

        .f-name {
            font-family: 'Montserrat', sans-serif;
            font-size: 15px;
            font-weight: 700;
        }

        .f-desc {
            margin: 0;
            font-size: 14px;
            color: var(--sub);
        }

        .spec-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        .spec-dl {
            margin: 0;
        }

        .spec-dl dt {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--accent-2);
            margin-top: 16px;
        }

        .spec-dl dt:first-child {
            margin-top: 0;
        }

        .spec-dl dd {
            margin: 4px 0 0;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--line);
            font-size: 14px;
            color: var(--sub);
        }

        .spec-dl dd strong {
            color: var(--ink);
        }

        .doc-rows {
            border-top: 1px solid var(--line);
        }

        .doc-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 22px 8px;
            border-bottom: 1px solid var(--line);
            flex-wrap: wrap;
            transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1), background-color 260ms ease;
        }

        .doc-item:hover {
            transform: translateX(4px);
            background: color-mix(in srgb, var(--accent) 4%, transparent);
        }

        .doc-meta {
            max-width: 64ch;
        }

        .doc-code {
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--accent-2);
            margin-bottom: 4px;
        }

        .doc-title {
            font-family: 'Montserrat', sans-serif;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .doc-sum {
            margin: 0;
            font-size: 13.5px;
            color: var(--sub);
        }

        .doc-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .outro {
            margin-top: 20px;
            padding-top: 36px;
            border-top: 1px solid var(--line-strong);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }

        .outro h2 {
            font-size: 22px;
        }

        .outro p {
            margin: 6px 0 0;
            font-size: 14px;
            color: var(--sub);
        }

        [data-reveal] {
            opacity: 0;
            transform: translateY(22px);
            transition:
                opacity 720ms cubic-bezier(0.22, 1, 0.36, 1),
                transform 720ms cubic-bezier(0.22, 1, 0.36, 1);
            transition-delay: var(--d, 0ms);
        }

        [data-reveal].is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        footer.site-ft {
            border-top: 1px solid var(--line);
            padding: 22px 0;
            font-size: 12.5px;
            color: var(--sub);
        }

        .ft-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .ft-inner a {
            color: var(--ink);
            text-decoration: none;
            font-weight: 500;
        }

        .ft-inner a:hover {
            text-decoration: underline;
        }

        @media (max-width: 820px) {
            .facts {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .two-col,
            .spec-split {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            .f-row {
                grid-template-columns: 1fr;
                gap: 6px;
                padding: 16px 4px;
            }
            .hd-nav a.anchor {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            [data-reveal] {
                opacity: 1;
                transform: none;
                transition: none;
            }
            .scroll-bar {
                display: none;
            }
        }
    </style>
</head>
<body class="about-page">
    <div class="scroll-bar" id="scroll-bar" aria-hidden="true"></div>
    <div class="ambient" aria-hidden="true"></div>

    <header class="site-hd">
        <div class="container hd-inner">
            <a class="brand" href="{{ route('tentang') }}">
                <img src="{{ asset('images/raidas-logo.png') }}" width="26" height="44" alt="Logo RAIDAS">
                <span>RAIDAS</span>
            </a>

            <nav class="hd-nav" aria-label="Navigasi halaman">
                <a class="anchor" href="#ruang-lingkup">Ruang Lingkup</a>
                <a class="anchor" href="#fitur">Fitur &amp; Panduan</a>
                <a class="anchor" href="#perangkat">Perangkat</a>
                <a class="anchor" href="#dokumen">Dokumen</a>
                <a class="cta-btn" href="{{ route('login') }}">Masuk Operator</a>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <div class="eyebrow" data-reveal style="--d: 0ms;">Sistem Pemantauan Saluran Drainase Cerdas</div>
            <h1 data-reveal style="--d: 90ms;">Saluran Tanpa Sampah, <em>RAIDAS</em> Solusinya</h1>
            <p class="hero-lead" data-reveal style="--d: 180ms;">
                Sistem pemantauan penumpukan sampah pada saluran air berbasis <em>Internet of Things</em> (IoT),
                klasifikasi citra <em>Convolutional Neural Network</em> (CNN), dan integrasi <em>Marker-Based Augmented Reality</em>
                pada platform Web dan Mobile untuk memantau ketinggian air, kekeruhan air, kondisi pencahayaan, serta
                penumpukan sampah di Jl. Bau Massepe, Kota Parepare.
            </p>
            <div class="hero-cta" data-reveal style="--d: 260ms;">
                <a class="cta-btn" href="{{ route('login') }}">Masuk ke Dasbor</a>
                <a class="ghost-btn" href="#dokumen">Unduh Dokumen SRS &amp; Panduan</a>
            </div>

            <div class="facts" data-reveal style="--d: 340ms;">
                <div>
                    <span class="fact-label">Lokasi</span>
                    <span class="fact-val">Jl. Bau Massepe, Parepare</span>
                </div>
                <div>
                    <span class="fact-label">Pengambilan Data</span>
                    <span class="fact-val">Otomatis / Interval &amp; Langsung</span>
                </div>
                <div>
                    <span class="fact-label">Klasifikasi &amp; AR</span>
                    <span class="fact-val">CNN · Marker-Based AR</span>
                </div>
                <div>
                    <span class="fact-label">Proyek</span>
                    <span class="fact-val">Teknologi Cerdas · Ilmu Komputer ITH</span>
                </div>
            </div>
        </div>
    </section>

    <main>
        <div class="container">
            <section class="band" id="ruang-lingkup">
                <div class="band-top" data-reveal>
                    <h2>Gambaran Umum, Peran &amp; Batasan</h2>
                    <p>Dirancang sebagai sarana pemantauan, peringatan dini, dan penyajian informasi kondisi saluran drainase.</p>
                </div>

                <div class="two-col">
                    <div data-reveal style="--d: 80ms;">
                        <h3 class="col-title">Cakupan Sistem &amp; Pengguna</h3>
                        <ul class="clean-list">
                            <li><strong>Tiga parameter utama:</strong> memantau citra penumpukan sampah, ketinggian air, dan tingkat kekeruhan air melalui perangkat IoT, dilengkapi deteksi kondisi pencahayaan sekitar.</li>
                            <li><strong>Klasifikasi CNN &amp; Marker-Based AR:</strong> mengklasifikasikan tingkat penumpukan sampah memakai model CNN serta menyajikan informasi kondisi saluran melalui pemindaian marker pada aplikasi mobile.</li>
                            <li><strong>Operator &amp; Masyarakat/Warga:</strong> <em>Operator</em> mengelola autentikasi, dasbor, kontrol LED, interval, riwayat, dan notifikasi melalui Web/Mobile; <em>Warga</em> dapat memindai marker AR pada mobile untuk melihat status saluran.</li>
                        </ul>
                    </div>

                    <div data-reveal style="--d: 180ms;">
                        <h3 class="col-title">Batasan Sistem</h3>
                        <ul class="clean-list">
                            <li><strong>Fokus pemantauan &amp; pelaporan:</strong> berfungsi sebagai sarana pemantauan dan penyajian informasi, bukan untuk pembersihan sampah atau penanganan genangan secara langsung.</li>
                            <li><strong>Konektivitas &amp; basis data:</strong> memerlukan jaringan Wi-Fi/internet untuk sinkronisasi data sensor real-time ke Firebase serta pengelolaan data citra dan riwayat pemantauan pada PostgreSQL.</li>
                            <li><strong>Lingkup faktor banjir:</strong> tidak mencakup pengendalian fisik otomatis maupun seluruh faktor penyebab banjir secara menyeluruh.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="band" id="fitur">
                <div class="band-top" data-reveal>
                    <h2>Fitur Utama &amp; Alur Pemakaian Website</h2>
                    <p>Kebutuhan fungsional utama (FR-01–FR-09) dan panduan penggunaan tombol pada website RAIDAS.</p>
                </div>

                <div class="feature-rows">
                    <div class="f-row" data-reveal style="--d: 40ms;">
                        <span class="f-idx">01</span>
                        <h3 class="f-name">Autentikasi &amp; Sesi</h3>
                        <p class="f-desc">Operator masuk (FR-01) menggunakan nama pengguna dan kata sandi (tersedia ikon mata untuk melihat sandi) di halaman Masuk, serta mengakhiri sesi (FR-09) melalui tombol <strong>Keluar</strong>.</p>
                    </div>
                    <div class="f-row" data-reveal style="--d: 80ms;">
                        <span class="f-idx">02</span>
                        <h3 class="f-name">Beranda &amp; Data Sensor</h3>
                        <p class="f-desc">Menampilkan ringkasan status saluran, ketinggian air, kekeruhan air, dan penumpukan sampah (FR-02, FR-03) dengan pembaruan berkala atau seketika lewat tombol <strong>Ambil Data Sekarang</strong>, grafik tren, <strong>Detail Air</strong>, <strong>Pratinjau Penuh</strong>, dan <strong>Reset Grafik</strong>.</p>
                    </div>
                    <div class="f-row" data-reveal style="--d: 120ms;">
                        <span class="f-idx">03</span>
                        <h3 class="f-name">Pengambilan &amp; Klasifikasi Citra</h3>
                        <p class="f-desc">Mendukung pengaturan interval pengambilan citra, pengambilan otomatis maupun manual (FR-04), serta pemrosesan klasifikasi penumpukan sampah berbasis CNN dan statusnya (FR-05).</p>
                    </div>
                    <div class="f-row" data-reveal style="--d: 160ms;">
                        <span class="f-idx">04</span>
                        <h3 class="f-name">Kontrol LED (Otomatis &amp; Manual)</h3>
                        <p class="f-desc">Pada menu <em>Cahaya &gt; Kontrol LED</em>, mode <strong>Otomatis</strong> menjalankan kendali lampu berdasarkan kondisi cahaya, sedangkan mode <strong>Manual</strong> memungkinkan operator menyalakan atau mematikan lampu LED 3W secara langsung.</p>
                    </div>
                    <div class="f-row" data-reveal style="--d: 200ms;">
                        <span class="f-idx">05</span>
                        <h3 class="f-name">Riwayat, AR, Notifikasi &amp; Pengaturan</h3>
                        <p class="f-desc">Menyajikan riwayat sensor, citra, dan klasifikasi (FR-06), pemindaian marker AR pada mobile (FR-07), notifikasi ambang batas ketinggian air, kekeruhan, dan sampah (FR-08), serta menu <em>Pengaturan</em> (Interval Data &amp; Pengguna), pencarian fitur, pengalih tema, dan tombol segarkan.</p>
                    </div>
                </div>
            </section>

            <section class="band" id="perangkat">
                <div class="band-top" data-reveal>
                    <h2>Perangkat Keras &amp; Perangkat Lunak</h2>
                    <p>Spesifikasi perangkat IoT, komputer/mobile, serta teknologi yang digunakan dalam sistem RAIDAS.</p>
                </div>

                <div class="spec-split">
                    <div data-reveal style="--d: 80ms;">
                        <h3 class="col-title">Perangkat Keras</h3>
                        <dl class="spec-dl">
                            <dt>Kontroler &amp; Kamera</dt>
                            <dd><strong>ESP32-S3-CAM / ESP32-S3 DevKitC-1 WROOM-1 (N16R8)</strong> (Dual-core Xtensa LX7 hingga 240 MHz, SRAM 512 KB, PSRAM 8 MB, Flash 16 MB) dan kamera <strong>OV3660 / OV2640</strong> dengan Wi-Fi 2,4 GHz.</dd>

                            <dt>Sensor Lapangan</dt>
                            <dd>Sensor ultrasonik ketinggian air <strong>AJ-SR04M / JSN-SR04T</strong>, sensor kekeruhan air (<strong>turbidity analog</strong>), dan sensor cahaya <strong>GY-302 BH1750</strong>.</dd>

                            <dt>Pencahayaan, Daya &amp; Perangkat Klien</dt>
                            <dd><strong>LED 3W / HPL 3W</strong>, LED Driver, MOSFET D4184, catu daya 5V 3A; komputer/smartphone dengan kamera belakang dan dukungan <strong>ARCore</strong> untuk fitur AR.</dd>
                        </dl>
                    </div>

                    <div data-reveal style="--d: 180ms;">
                        <h3 class="col-title">Perangkat Lunak &amp; Basis Data</h3>
                        <dl class="spec-dl">
                            <dt>Web, Mobile &amp; Augmented Reality</dt>
                            <dd><strong>PHP (Laravel)</strong>, HTML, CSS, JavaScript, Bootstrap, Apache/Nginx; aplikasi mobile <strong>Flutter (Dart)</strong>; serta <strong>Unity (C#)</strong> dengan metode <strong>Marker-Based AR</strong>.</dd>

                            <dt>Pengolahan Citra (CNN) &amp; Basis Data</dt>
                            <dd><strong>Python</strong> dengan <strong>TensorFlow / PyTorch</strong>, OpenCV, NumPy, dan Matplotlib untuk klasifikasi <strong>CNN</strong>; <strong>Firebase Realtime Database</strong> (data sensor) &amp; <strong>PostgreSQL</strong> (data citra dan hasil pemantauan).</dd>
                        </dl>
                    </div>
                </div>
            </section>

            <section class="band" id="dokumen">
                <div class="band-top" data-reveal>
                    <h2>Dokumen Resmi RAIDAS</h2>
                    <p>Unduh salinan lengkap dokumen spesifikasi kebutuhan dan panduan penggunaan website.</p>
                </div>

                <div class="doc-rows" data-reveal style="--d: 80ms;">
                    <div class="doc-item">
                        <div class="doc-meta">
                            <div class="doc-code">SRS • 31 Halaman</div>
                            <h3 class="doc-title">DOKUMEN SOFTWARE REQUIREMENTS SPECIFICATION (SRS) — RAIDAS</h3>
                            <p class="doc-sum">
                                Memuat tujuan, ruang lingkup, batasan sistem, karakteristik pengguna, spesifikasi perangkat keras &amp; lunak,
                                kebutuhan fungsional (FR-01–FR-09), kebutuhan non-fungsional (NFR-01–NFR-06), Use Case, dan Activity Diagram.
                            </p>
                        </div>
                        <div class="doc-actions">
                            <a class="cta-btn" href="{{ route('tentang.unduh.srs') }}" download>Unduh SRS (.pdf)</a>
                        </div>
                    </div>

                    <div class="doc-item">
                        <div class="doc-meta">
                            <div class="doc-code">Panduan Website • 8 Halaman</div>
                            <h3 class="doc-title">Panduan Penggunaan Website — Drainase Cerdas (RAIDAS)</h3>
                            <p class="doc-sum">
                                Menjelaskan alur pemakaian website dari login, tombol pada menu dan bilah atas, halaman Beranda,
                                Kontrol LED (Otomatis &amp; Manual), Pengaturan, Logout, hingga tips penggunaan tombol.
                            </p>
                        </div>
                        <div class="doc-actions">
                            <a class="cta-btn" href="{{ route('tentang.unduh.panduan') }}" download>Unduh Panduan (.pdf)</a>
                        </div>
                    </div>
                </div>
            </section>

            <div class="outro" data-reveal>
                <div>
                    <h2>Akses Dasbor Operator RAIDAS</h2>
                    <p>Masuk untuk memantau data sensor, tangkapan kamera, kontrol LED, status saluran, dan riwayat pemantauan.</p>
                </div>
                <a class="cta-btn" href="{{ route('login') }}">Masuk Sekarang</a>
            </div>
        </div>
    </main>

    <footer class="site-ft">
        <div class="container ft-inner">
            <span>&copy; {{ date('Y') }} RAIDAS — Proyek Teknologi Cerdas, Program Studi Ilmu Komputer ITH</span>
            <a href="{{ route('login') }}">Kembali ke Halaman Masuk</a>
        </div>
    </footer>

    <script>
        (function () {
            var bar = document.getElementById('scroll-bar');
            function updateScrollBar() {
                if (!bar) return;
                var h = document.documentElement.scrollHeight - window.innerHeight;
                var pct = h > 0 ? Math.min(100, Math.max(0, (window.scrollY / h) * 100)) : 0;
                bar.style.width = pct + '%';
            }
            window.addEventListener('scroll', updateScrollBar, { passive: true });
            updateScrollBar();

            var els = document.querySelectorAll('[data-reveal]');
            if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                els.forEach(function (el) { el.classList.add('is-visible'); });
                return;
            }

            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

            els.forEach(function (el) { io.observe(el); });
        })();
    </script>
</body>
</html>