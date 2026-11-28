<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Tentang RAIDAS | Sistem Pemantauan Saluran Drainase Cerdas</title>
    <link rel="icon" href="{{ asset('images/raidas-logo.png') }}" type="image/png">
    <script>try{var t=localStorage.getItem('raidas-tema')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.dataset.theme=t}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:ital,wght@0,600;0,700;1,700&display=swap">
    @vite(['resources/css/masuk.css'])
</head>
<body class="about-page">
    <header class="ab-hero" style="--logo-url: url('{{ asset('images/raidas-logo.png') }}');">
        <div class="ab-wrap">
            <nav class="ab-nav" aria-label="Navigasi halaman">
                <a class="ab-brand" href="{{ route('tentang') }}">
                    <img src="{{ asset('images/raidas-logo.png') }}" width="34" height="58" alt="Logo RAIDAS">
                    <span>RAIDAS</span>
                </a>
                <a class="btn-login" href="{{ route('login') }}">Masuk Operator</a>
            </nav>

            <div class="ab-hero-body">
                <span class="ab-badge">Sistem Pemantauan Drainase Cerdas</span>
                <h1>Saluran Tanpa Sampah, RAIDAS Solusinya</h1>
                <p>
                    RAIDAS adalah prototipe sistem pemantauan saluran drainase berbasis website yang mengintegrasikan
                    perangkat keras IoT, kamera pemantau, dan model <em>Convolutional Neural Network</em> (CNN) untuk
                    memantau ketinggian air, kekeruhan air, penumpukan sampah, serta kondisi pencahayaan di
                    Jl. Bau Massepe, Kota Parepare.
                </p>
                <div class="ab-actions">
                    <a class="btn-green" href="{{ route('login') }}">Masuk ke Dasbor</a>
                    <a class="btn-more" href="#fitur-utama">Pelajari Fitur &amp; Sistem</a>
                </div>
            </div>
        </div>
    </header>

    <main class="ab-main">
        <div class="ab-wrap">
            {{-- Ringkasan Sistem & Ruang Lingkup --}}
            <section class="ab-sec" id="ringkasan">
                <div class="ab-sec-head">
                    <h2>Gambaran Umum &amp; Ruang Lingkup Sistem</h2>
                    <p>Dirancang sebagai sarana pemantauan dan penyajian informasi kondisi saluran drainase secara terstruktur.</p>
                </div>

                <div class="ab-grid">
                    <article class="ab-card">
                        <span class="ab-num">01</span>
                        <h3>Pemantauan &amp; Informasi</h3>
                        <p>
                            Mengumpulkan data ketinggian air, kekeruhan air, kondisi pencahayaan, dan citra visual
                            saluran, lalu menampilkannya ke Web Dashboard secara berkala setiap 1 jam maupun langsung.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">02</span>
                        <h3>Klasifikasi Sampah (CNN)</h3>
                        <p>
                            Menganalisis gambar dari kamera OV2640 menggunakan pendekatan <em>Convolutional Neural Network</em> (CNN)
                            untuk mengklasifikasikan tingkat penumpukan sampah menjadi kategori rendah, sedang, dan tinggi.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">03</span>
                        <h3>Batasan Prototipe</h3>
                        <p>
                            Berfokus pada pemantauan dan pelaporan kondisi saluran dalam bentuk prototipe; tidak mencakup
                            pengendalian pintu/aliran air otomatis, pembersihan otomatis, atau penanganan seluruh faktor banjir.
                        </p>
                    </article>
                </div>
            </section>

            {{-- Fitur Utama RAIDAS --}}
            <section class="ab-sec" id="fitur-utama">
                <div class="ab-sec-head">
                    <h2>Fitur Utama RAIDAS</h2>
                    <p>Seluruh fitur dirancang untuk membantu operator membaca kondisi saluran dengan cepat dan akurat.</p>
                </div>

                <div class="ab-grid">
                    <article class="ab-card">
                        <span class="ab-num">F1</span>
                        <h3>Ketinggian &amp; Kekeruhan Air</h3>
                        <p>
                            Mengukur tinggi muka air dan tingkat kekeruhan air pada saluran. Kekeruhan air dikelompokkan
                            ke dalam status rendah, sedang, dan tinggi.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">F2</span>
                        <h3>Deteksi &amp; Visual Saluran</h3>
                        <p>
                            Menampilkan citra visual dari kamera serta hasil klasifikasi tingkat penumpukan sampah
                            (rendah, sedang, tinggi) dan ringkasan status kondisi saluran.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">F3</span>
                        <h3>Mode Otomatis &amp; Langsung</h3>
                        <p>
                            Mendukung pengambilan data otomatis setiap 1 jam serta pemantauan langsung (<em>on-demand</em>)
                            melalui Web Dashboard kapan saja dibutuhkan.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">F4</span>
                        <h3>Pencahayaan Adaptif</h3>
                        <p>
                            Mendeteksi status lingkungan terang atau gelap dan mengaktifkan lampu LED secara otomatis
                            saat kondisi gelap guna mendukung pengambilan gambar.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">F5</span>
                        <h3>Web Dashboard &amp; Riwayat</h3>
                        <p>
                            Menyajikan seluruh parameter pemantauan dalam satu dasbor terpusat serta menyimpan catatan
                            waktu dan riwayat pemantauan untuk ditinjau kembali.
                        </p>
                    </article>
                </div>
            </section>

            {{-- Perangkat Keras & Perangkat Lunak --}}
            <section class="ab-sec" id="arsitektur">
                <div class="ab-sec-head">
                    <h2>Perangkat Keras &amp; Perangkat Lunak Pendukung</h2>
                    <p>Komponen utama yang digunakan dalam pengembangan dan pengoperasian prototipe RAIDAS.</p>
                </div>

                <div class="ab-grid">
                    <article class="ab-card">
                        <span class="ab-num">HW</span>
                        <h3>Perangkat Keras IoT</h3>
                        <p>
                            ESP32-S3 DevKitC-1 WROOM-1 (N16R8), kamera OV2640 160° Wide Angle, sensor ultrasonik
                            <em>waterproof</em> (AJ-SR04M/JSN-SR04T), sensor kekeruhan (<em>turbidity</em>), sensor cahaya
                            GY-302 BH1750, LED HPL 3W + LED Driver + MOSFET D4184, serta catu daya 5V 3A.
                        </p>
                    </article>

                    <article class="ab-card">
                        <span class="ab-num">SW</span>
                        <h3>Perangkat Lunak &amp; Basis Data</h3>
                        <p>
                            Arduino IDE untuk firmware mikrokontroler, Python (PyTorch, OpenCV, NumPy) untuk pengolahan
                            citra dan model CNN, PHP &amp; Laravel untuk backend serta Web Dashboard, dan PostgreSQL
                            untuk penyimpanan data dan riwayat pemantauan.
                        </p>
                    </article>
                </div>
            </section>

            {{-- Call to Action --}}
            <section class="ab-cta">
                <div>
                    <h2>Akses Dasbor Operator RAIDAS</h2>
                    <p>Masuk dengan akun operator untuk memantau data sensor, tangkapan kamera, status saluran, dan riwayat pemantauan.</p>
                </div>
                <a class="btn-green" href="{{ route('login') }}">Masuk Sekarang</a>
            </section>
        </div>
    </main>

    <footer class="ab-foot">
        <div class="ab-wrap">
            <span>&copy; {{ date('Y') }} RAIDAS — Proyek Teknologi Cerdas, Program Studi Ilmu Komputer ITH</span>
            <a href="{{ route('login') }}">Kembali ke Halaman Masuk</a>
        </div>
    </footer>
</body>
</html>