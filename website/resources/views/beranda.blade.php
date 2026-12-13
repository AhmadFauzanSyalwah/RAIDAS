@extends('layouts.app', [
    'bagian' => 'beranda',
    'judul' => 'Beranda',
    'ket' => 'Kondisi saluran drainase ' . config('raidas.lokasi')
])

@php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil)->timezone('Asia/Makassar');
    } elseif ($waktuTampil instanceof \Illuminate\Support\CarbonInterface) {
        $waktuTampil = $waktuTampil->copy()->timezone('Asia/Makassar');
    }

    $kelasCnn = $terbaru['kelas'] ?? null;
    $sampahTampil = filled($kelasCnn)
        ? strtoupper((string) $kelasCnn) . (isset($terbaru['prob_berisiko']) ? ' (' . number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%)' : '')
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $rawAir = $terbaru['air'] ?? null;
    $angkaAirTampil = ($rawAir !== null && $rawAir !== '' && is_numeric($rawAir))
        ? \App\Support\Klasifikasi::angka($rawAir)
        : '0';

    $airNumerik = ($rawAir !== null && $rawAir !== '' && is_numeric($rawAir)) ? (float) $rawAir : 0.0;
    $ambangAir = config('raidas.ambang.air', []);
    $batasAman = isset($ambangAir['aman']) && is_numeric($ambangAir['aman']) ? (float) $ambangAir['aman'] : 10.0;
    $batasNetral = isset($ambangAir['netral']) && is_numeric($ambangAir['netral']) ? (float) $ambangAir['netral'] : 20.0;
    $batasBahaya = isset($ambangAir['bahaya']) && is_numeric($ambangAir['bahaya']) ? (float) $ambangAir['bahaya'] : 30.0;

    if ($airNumerik >= $batasBahaya) {
        $levelAirAwal = 'Bahaya';
    } elseif ($airNumerik >= $batasNetral) {
        $levelAirAwal = 'Siaga';
    } elseif ($airNumerik > $batasAman) {
        $levelAirAwal = 'Waspada';
    } else {
        $levelAirAwal = 'Aman';
    }

    $statusSensorAirAwal = $terbaru['status_sensor_air'] ?? 'VALID';
    $statusSensorKeruhAwal = $terbaru['status_sensor_keruh'] ?? 'NORMAL';

    $rawKeruh = $terbaru['nilai_adc'] ?? ($terbaru['keruh'] ?? null);
    $angkaKeruhTampil = ($rawKeruh !== null && $rawKeruh !== '' && is_numeric($rawKeruh))
        ? \App\Support\Klasifikasi::angka($rawKeruh)
        : '0';

    $deretAman = is_array($deret ?? null) ? $deret : [];
    $riwayatKameraAman = $riwayatKamera ?? collect();
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <style>
        .beranda-wrap {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .beranda-wrap .c h3 {
            font-size: 18px;
            margin-bottom: 6px;
        }
        .beranda-wrap .c .val {
            font-size: clamp(34px, 6.5vw, 46px);
            line-height: 1.15;
            margin: 10px 0 12px;
        }
        .beranda-wrap .status-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 4px;
        }
        .beranda-wrap .bdg--lg {
            display: inline-block;
            font-size: 17px !important;
            font-weight: 700 !important;
            padding: 7px 18px !important;
            border-radius: 999px;
            letter-spacing: 0.01em;
        }

        .beranda-charts-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .beranda-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .beranda-charts-row {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
            gap: 16px !important;
            width: 100%;
        }
        .beranda-charts-row > .c {
            min-width: 0;
            width: 100%;
        }
        @media (max-width: 900px) {
            .beranda-charts-row {
                grid-template-columns: minmax(0, 1fr) !important;
            }
        }
        .beranda-chart-box {
            position: relative;
            height: 270px;
            min-height: 270px;
            width: 100%;
            padding: 10px 8px 6px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(59, 130, 246, 0.07) 0%, rgba(15, 23, 42, 0.02) 100%);
        }
        .beranda-chart-box canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
        }
        .beranda-chart-fallback {
            position: absolute;
            inset: 10px 8px 6px;
            display: none;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 16px;
            border-radius: 10px;
            font-size: 14.5px;
            background: rgba(15, 23, 42, 0.04);
        }
        .beranda-chart-fallback.is-visible {
            display: flex;
        }
        .beranda-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .beranda-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 13px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 500;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(148, 163, 184, 0.1);
        }
        .beranda-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
        }
        .beranda-dot--air {
            background: #38bdf8;
            box-shadow: 0 0 8px rgba(56, 189, 248, 0.65);
        }
        .beranda-dot--keruh {
            background: #f59e0b;
            box-shadow: 0 0 8px rgba(245, 158, 11, 0.65);
        }
        .beranda-table-card .head {
            margin-bottom: 14px;
        }
        .beranda-table-card table th {
            font-weight: 600;
            letter-spacing: 0.01em;
            opacity: 0.85;
        }
        .beranda-table-card table tr {
            transition: background-color 0.18s ease;
        }
        .beranda-table-card table tbody tr:hover {
            background: rgba(99, 102, 241, 0.06);
        }
        .foto-modal[hidden] {
            display: none;
        }
        .foto-modal {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .foto-modal__backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.72);
            backdrop-filter: blur(3px);
        }
        .foto-modal__box {
            position: relative;
            z-index: 1;
            width: min(680px, 100%);
            max-height: 90vh;
            overflow: auto;
            border-radius: 14px;
            padding: 16px;
            background: var(--card, #0f172a);
            border: 1px solid rgba(148, 163, 184, 0.25);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
        }
        .foto-modal__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .foto-modal__body img {
            display: block;
            width: 100%;
            max-height: 68vh;
            object-fit: contain;
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.5);
        }
    </style>

    <div class="beranda-wrap">
        <div class="hero">
            <div>
                <div class="s">Status kondisi saluran</div>

                <div class="big" data-bind="status-teks">
                    {{ $terbaru['status'] ?? 'Belum tersedia' }}
                </div>

                <p>
                    Kondisi saluran drainase {{ config('raidas.lokasi') }}
                </p>
            </div>

            <div class="box">
                <div class="s">Pembaruan terakhir</div>

                <b class="m" style="font-size:20px" data-bind="waktu">
                    {{ $waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') . ' WITA' : 'Belum ada data' }}
                </b>

                <div class="bar" aria-hidden="true">
                    <i data-bind="progres"></i>
                </div>

                <div class="s" data-bind="hitung">
                    Menunggu data pertama dari perangkat.
                </div>

                <button
                    class="btn"
                    type="button"
                    data-aksi="ambil"
                    style="margin-top:10px"
                >
                    Ambil Data Sekarang
                </button>

                <p
                    class="s"
                    data-ambil-status
                    role="status"
                    style="margin-top:8px"
                ></p>
            </div>
        </div>

        <div class="g g3">
            {{-- KETINGGIAN AIR --}}
            <div class="c">
                <h3>Ketinggian air</h3>

                <div class="val">
                    <span data-bind="air">{{ $angkaAirTampil }}</span>
                    <small> cm</small>
                </div>

                <div class="status-group">
                    <span
                        class="bdg {{ \App\Support\Klasifikasi::kelasBadge($levelAirAwal) }} bdg--lg"
                        data-bind="level-air"
                    >
                        {{ $levelAirAwal }}
                    </span>

                    <span
                        class="bdg {{ \App\Support\Klasifikasi::kelasBadge($statusSensorAirAwal) }} bdg--lg"
                        data-bind="status-sensor-air"
                    >
                        {{ $statusSensorAirAwal }}
                    </span>
                </div>
            </div>

            {{-- KEKERUHAN AIR --}}
            <div class="c">
                <h3>Nilai sensor kekeruhan</h3>

                <div class="val">
                    <span data-bind="keruh">
                        {{ $angkaKeruhTampil }}
                    </span>
                    <small> ADC</small>
                </div>

                <div class="status-group">
                    <span
                        class="bdg {{ \App\Support\Klasifikasi::kelasBadge($statusSensorKeruhAwal) }} bdg--lg"
                        data-bind="status-sensor-keruh"
                    >
                        {{ $statusSensorKeruhAwal }}
                    </span>
                </div>
            </div>

            {{-- SAMPAH DAN PENCAHAYAAN --}}
            <div class="c">
                <h3>Penumpukan sampah</h3>

                <div class="val" data-bind="level-sampah-teks">
                    {{ $sampahTampil }}
                </div>

                <div class="status-group">
                    <span class="bdg nt bdg--lg">
                        Cahaya: <span data-bind="cahaya">{{ $terbaru['cahaya'] ?? '–' }}</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- TOOLBAR & 2 GRAFIK TREN (KIRI & KANAN) --}}
        <div class="beranda-charts-toolbar">
            <span class="s" id="statusSimpanGrafik">
                Grafik per 1 menit (WITA) · Tersimpan tetap &amp; mengulang tiap lewat 00:00 WITA
            </span>
            <div class="beranda-toolbar-actions">
                <a href="{{ route('riwayat.grafik') }}" class="btn">
                    Lihat Riwayat Grafik
                </a>
                <button type="button" class="btn d" id="btnResetGrafik">
                    Reset Grafik
                </button>
            </div>
        </div>

        <div class="beranda-charts-row">
            {{-- GRAFIK KIRI: ANGKA KETINGGIAN AIR DI KIRI, STATUS DI BAWAH --}}
            <div class="c">
                <div class="head">
                    <div>
                        <h3>Tren ketinggian air</h3>
                        <p class="s">Titik per 1 menit (WITA) · Angka di sumbu kiri (cm), status di bawah grafik</p>
                    </div>
                    <a class="btn d" href="{{ route('air') }}">Detail Air</a>
                </div>

                <div id="grafik-air-wadah">
                    <div class="beranda-chart-box">
                        <canvas id="canvasGrafikAir" aria-label="Grafik tren ketinggian air"></canvas>
                        <div id="fallbackGrafikAir" class="beranda-chart-fallback">
                            Pustaka grafik belum termuat. Periksa koneksi internet atau muat ulang halaman.
                        </div>
                    </div>
                    <div class="beranda-pills">
                        <span class="beranda-pill">
                            <span class="beranda-dot beranda-dot--air"></span>
                            <span id="ringkas-air">Angka: {{ $angkaAirTampil }} cm</span>
                        </span>
                        <span class="beranda-pill">
                            <span id="status-air-bawah">Status: {{ $levelAirAwal }} · {{ $statusSensorAirAwal }}</span>
                        </span>
                    </div>
                </div>
            </div>

            {{-- GRAFIK KANAN: ANGKA KEKERUHAN DI KIRI, STATUS DI BAWAH --}}
            <div class="c">
                <div class="head">
                    <div>
                        <h3>Tren tingkat kekeruhan</h3>
                        <p class="s">Titik per 1 menit (WITA) · Angka di sumbu kiri (ADC / NTU), status di bawah grafik</p>
                    </div>
                    <a class="btn d" href="{{ route('pratinjau') }}">Pratinjau Penuh</a>
                </div>

                <div id="grafik-keruh-wadah">
                    <div class="beranda-chart-box">
                        <canvas id="canvasGrafikKeruh" aria-label="Grafik tren tingkat kekeruhan"></canvas>
                        <div id="fallbackGrafikKeruh" class="beranda-chart-fallback">
                            Pustaka grafik belum termuat. Periksa koneksi internet atau muat ulang halaman.
                        </div>
                    </div>
                    <div class="beranda-pills">
                        <span class="beranda-pill">
                            <span class="beranda-dot beranda-dot--keruh"></span>
                            <span id="ringkas-keruh">Angka: {{ $angkaKeruhTampil }} ADC</span>
                        </span>
                        <span class="beranda-pill">
                            <span id="status-keruh-bawah">Status: {{ $statusSensorKeruhAwal }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- RIWAYAT KAMERA HASIL PREDIKSI --}}
        <div class="c beranda-table-card">
            <div class="head">
                <div>
                    <h3>Riwayat kamera hasil prediksi</h3>
                    <p class="s">Hasil deteksi sampah dari kamera yang diproses model CNN</p>
                </div>
                <a class="btn d" href="{{ route('kamera.penumpukan') }}">Lihat Semua Prediksi</a>
            </div>

            @if ($riwayatKameraAman->isEmpty())
                <div class="empty">
                    <b>Belum ada riwayat prediksi kamera</b>
                    Hasil prediksi kamera akan muncul di sini setelah perangkat mengirim gambar ke sistem.
                </div>
            @else
                <div class="tw" tabindex="0" role="region" aria-label="Tabel riwayat kamera hasil prediksi">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Kamera</th>
                                <th scope="col">Hasil Prediksi</th>
                                <th scope="col">Confidence</th>
                                <th scope="col">Prob. Berisiko</th>
                                <th scope="col">Foto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatKameraAman as $item)
                                @php
                                    $kelasBadge = \App\Support\Klasifikasi::kelasBadge($item['kelas'] ?? null);
                                @endphp
                                <tr>
                                    <td>{{ $item['waktu']->copy()->timezone('Asia/Makassar')->translatedFormat('j M, H:i:s') }} WITA</td>
                                    <td>{{ $item['sumber'] }}</td>
                                    <td><span class="bdg {{ $kelasBadge }}">{{ $item['kelas'] }}</span></td>
                                    <td>{{ $item['confidence'] ?? '–' }}</td>
                                    <td>{{ $item['prob_berisiko'] ?? '–' }}</td>
                                    <td>
                                        @if (! empty($item['gambar']))
                                            <button
                                                type="button"
                                                class="btn d"
                                                data-lihat-foto
                                                data-foto-url="{{ $item['gambar'] }}"
                                                data-foto-judul="{{ $item['sumber'] }} — {{ $item['kelas'] }}"
                                                data-foto-waktu="{{ $item['waktu']->copy()->timezone('Asia/Makassar')->translatedFormat('j M Y, H:i:s') }} WITA"
                                            >
                                                Lihat
                                            </button>
                                        @else
                                            –
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- MODAL PREVIEW FOTO --}}
    <div id="modalFotoKamera" class="foto-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modalFotoJudul">
        <div class="foto-modal__backdrop" data-tutup-foto></div>
        <div class="foto-modal__box">
            <div class="foto-modal__head">
                <div>
                    <h4 id="modalFotoJudul" style="margin:0">Foto Hasil Kamera</h4>
                    <div id="modalFotoWaktu" class="s"></div>
                </div>
                <button type="button" class="btn d" data-tutup-foto aria-label="Tutup pratinjau foto">Tutup</button>
            </div>
            <div class="foto-modal__body">
                <img id="modalFotoImg" src="" alt="Pratinjau foto hasil kamera">
                <p id="modalFotoKosong" class="s" hidden style="margin-top:8px">
                    Gambar tidak dapat dimuat. Pastikan server FastAPI aktif dan file foto tersedia.
                </p>
            </div>
        </div>
    </div>

    <script type="application/json" id="dataAwalDeretBeranda">@json($deretAman)</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onerror="var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.3/dist/chart.umd.min.js';document.head.appendChild(s);"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvasAir = document.getElementById('canvasGrafikAir');
            const canvasKeruh = document.getElementById('canvasGrafikKeruh');
            const fallbackAir = document.getElementById('fallbackGrafikAir');
            const fallbackKeruh = document.getElementById('fallbackGrafikKeruh');
            const ringkasAir = document.getElementById('ringkas-air');
            const statusAirBawah = document.getElementById('status-air-bawah');
            const ringkasKeruh = document.getElementById('ringkas-keruh');
            const statusKeruhBawah = document.getElementById('status-keruh-bawah');
            const btnResetGrafik = document.getElementById('btnResetGrafik');
            const statusSimpanGrafik = document.getElementById('statusSimpanGrafik');

            const STORAGE_KEY = 'raidas_beranda_grafik_persisten_v1';
            const MAX_POINTS = 1440;
            const INTERVAL_DETIK = 60;
            const WITA_OFFSET_DETIK = 8 * 3600; // UTC+8 (WITA)
            const ZONA_WAKTU = 'Asia/Makassar';

            const bucketMenit = (detik) => Math.floor(Number(detik) / INTERVAL_DETIK);
            const ukuranTitik = (jumlah) => (jumlah > 24 ? 2 : jumlah > 6 ? 2.5 : 3.5);

            const getTanggalWitaDariDetik = (detik) => {
                const witaDate = new Date((Number(detik) + WITA_OFFSET_DETIK) * 1000);
                const y = witaDate.getUTCFullYear();
                const m = String(witaDate.getUTCMonth() + 1).padStart(2, '0');
                const d = String(witaDate.getUTCDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            };

            const getTanggalWitaSekarang = () => getTanggalWitaDariDetik(Math.floor(Date.now() / 1000));

            const normalisasiDetik = (t) => {
                if (t === null || t === undefined || t === '') return null;
                if (typeof t === 'string' && !/^\d+(\.\d+)?$/.test(t.trim())) {
                    const parsedMs = Date.parse(t);
                    return Number.isFinite(parsedMs) && parsedMs > 0 ? Math.floor(parsedMs / 1000) : null;
                }
                const num = Number(t);
                if (!Number.isFinite(num) || num <= 0) return null;
                return num > 1e11 ? Math.floor(num / 1000) : Math.floor(num);
            };

            const tentukanLevelAir = (cm) => {
                if (cm === null || cm === undefined || !Number.isFinite(Number(cm))) return 'Aman';
                const ambang = window.RAIDAS?.ambang?.air || {};
                const aman = Number.isFinite(Number(ambang.aman)) ? Number(ambang.aman) : 10;
                const netral = Number.isFinite(Number(ambang.netral)) ? Number(ambang.netral) : 20;
                const bahaya = Number.isFinite(Number(ambang.bahaya)) ? Number(ambang.bahaya) : 30;
                const val = Number(cm);
                if (val >= bahaya) return 'Bahaya';
                if (val >= netral) return 'Siaga';
                if (val > aman) return 'Waspada';
                return 'Aman';
            };

            const kelasDariLevel = (label) => ({
                Aman: 'sf',
                Rendah: 'sf',
                VALID: 'sf',
                NORMAL: 'sf',
                Aktif: 'sf',
                Waspada: 'wb',
                Netral: 'wb',
                Sedang: 'wb',
                Siaga: 'wb',
                Bahaya: 'db',
                Tinggi: 'db',
                Banyak: 'db',
                TIDAK_VALID: 'db',
            }[label] ?? 'nt');

            const sinkronBadge = (selector, label) => {
                if (!label) return;
                document.querySelectorAll(selector).forEach((el) => {
                    el.textContent = label;
                    el.classList.remove('sf', 'wb', 'db', 'nt');
                    el.classList.add(kelasDariLevel(label));
                });
            };

            const fmtJam = (detik) => new Intl.DateTimeFormat('id-ID', {
                timeZone: ZONA_WAKTU,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            }).format(new Date(Number(detik) * 1000));

            const fmtAngka = (val) => new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 2,
            }).format(val);

            const parseAngkaDom = (selector) => {
                const raw = document.querySelector(selector)?.textContent?.trim();
                if (!raw || raw === '–') return null;
                const normalized = raw.includes(',') && raw.includes('.')
                    ? raw.replace(/\./g, '').replace(',', '.')
                    : raw.includes(',')
                        ? raw.replace(',', '.')
                        : raw;
                const num = Number(normalized);
                return Number.isFinite(num) ? num : null;
            };

            const ambilAngkaAir = (p) => {
                if (!p || typeof p !== 'object') return null;
                const candidate = p.air ?? p.water ?? p.tinggi_air ?? p.ketinggian_air ?? p.level_air ?? null;
                if (candidate === null || candidate === undefined || candidate === '') return null;
                const num = Number(candidate);
                return Number.isFinite(num) && num >= 0 ? num : null;
            };

            const ambilAngkaKeruh = (p) => {
                if (!p || typeof p !== 'object') return null;
                const candidate = p.keruh ?? p.turb ?? p.ntu ?? p.nilai_adc ?? p.adc ?? p.tingkat_kekeruhan ?? null;
                if (candidate === null || candidate === undefined || candidate === '') return null;
                const num = Number(candidate);
                return Number.isFinite(num) && num >= 0 ? num : null;
            };

            let hariAktifWita = getTanggalWitaSekarang();

            const gabungTitikMenit = (daftarMentah, tanggalWitaTarget = hariAktifWita) => {
                const peta = new Map();

                for (const item of daftarMentah) {
                    if (!item || typeof item !== 'object') continue;
                    const sec = normalisasiDetik(item.t ?? item.at ?? item.timestamp ?? item.waktu_prediksi);
                    if (!sec) continue;
                    if (getTanggalWitaDariDetik(sec) !== tanggalWitaTarget) continue;

                    const tBucket = bucketMenit(sec) * INTERVAL_DETIK;
                    const airBaru = ambilAngkaAir(item);
                    const keruhBaru = ambilAngkaKeruh(item);

                    if (airBaru === null && keruhBaru === null) continue;

                    const lama = peta.get(tBucket);
                    if (lama) {
                        peta.set(tBucket, {
                            t: tBucket,
                            air: airBaru !== null ? airBaru : lama.air,
                            keruh: keruhBaru !== null ? keruhBaru : lama.keruh,
                        });
                    } else {
                        peta.set(tBucket, {
                            t: tBucket,
                            air: airBaru,
                            keruh: keruhBaru,
                        });
                    }
                }

                return Array.from(peta.values())
                    .sort((a, b) => a.t - b.t)
                    .slice(-MAX_POINTS);
            };

            const muatTitikTersimpan = (tanggalWitaTarget = hariAktifWita) => {
                try {
                    const raw = localStorage.getItem(STORAGE_KEY);
                    if (!raw) return [];
                    const parsed = JSON.parse(raw);

                    if (parsed && !Array.isArray(parsed) && typeof parsed === 'object') {
                        if (parsed.tanggalWita && parsed.tanggalWita !== tanggalWitaTarget) {
                            return [];
                        }
                        if (Array.isArray(parsed.points)) {
                            return gabungTitikMenit(parsed.points, tanggalWitaTarget);
                        }
                        return [];
                    }

                    if (Array.isArray(parsed)) {
                        return gabungTitikMenit(parsed, tanggalWitaTarget);
                    }
                    return [];
                } catch (_) {
                    return [];
                }
            };

            const simpanTitik = (list, tanggalWitaTarget = hariAktifWita) => {
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({
                        tanggalWita: tanggalWitaTarget,
                        points: gabungTitikMenit(list, tanggalWitaTarget),
                    }));
                } catch (_) {}
            };

            let dataAwalServer = [];
            try {
                const elAwal = document.getElementById('dataAwalDeretBeranda');
                const parsedAwal = elAwal ? JSON.parse(elAwal.textContent || '[]') : [];
                if (Array.isArray(parsedAwal)) {
                    dataAwalServer = parsedAwal;
                }
            } catch (_) {
                dataAwalServer = [];
            }

            let chartAir = null;
            let chartKeruh = null;
            let points = [];

            const perbaruiRingkasan = (list, overrideLevelAir = null) => {
                const airVals = list
                    .map((p) => p.air)
                    .filter((v) => v !== null && v !== undefined && Number.isFinite(Number(v)))
                    .map(Number);

                const airTerakhir = parseAngkaDom('[data-bind="air"]') ?? (airVals.length ? airVals[airVals.length - 1] : null);
                const levelAirAktif = overrideLevelAir || tentukanLevelAir(airTerakhir);
                const sensorAirAktif = document.querySelector('[data-bind="status-sensor-air"]')?.textContent?.trim() || '{{ $statusSensorAirAwal }}';
                const sensorKeruhAktif = document.querySelector('[data-bind="status-sensor-keruh"]')?.textContent?.trim() || '{{ $statusSensorKeruhAwal }}';

                sinkronBadge('[data-bind="level-air"]', levelAirAktif);
                sinkronBadge('[data-bind="status-sensor-air"]', sensorAirAktif);
                sinkronBadge('[data-bind="status-sensor-keruh"]', sensorKeruhAktif);

                if (ringkasAir) {
                    ringkasAir.textContent = airTerakhir !== null
                        ? `Angka: ${fmtAngka(airTerakhir)} cm`
                        : 'Angka: 0 cm';
                }
                if (statusAirBawah) {
                    statusAirBawah.textContent = `Status: ${levelAirAktif} · ${sensorAirAktif}`;
                }

                const keruhVals = list
                    .map((p) => p.keruh)
                    .filter((v) => v !== null && v !== undefined && Number.isFinite(Number(v)))
                    .map(Number);

                const keruhDom = parseAngkaDom('[data-bind="keruh"]');
                const keruhTerakhir = (keruhDom !== null && keruhDom >= 0)
                    ? keruhDom
                    : (keruhVals.length ? keruhVals[keruhVals.length - 1] : null);

                if (ringkasKeruh) {
                    ringkasKeruh.textContent = keruhTerakhir !== null
                        ? `Angka: ${fmtAngka(keruhTerakhir)} ADC`
                        : 'Angka: 0 ADC';
                }
                if (statusKeruhBawah) {
                    statusKeruhBawah.textContent = `Status: ${sensorKeruhAktif}`;
                }
            };

            const renderUlangChart = () => {
                if (typeof Chart === 'undefined') {
                    perbaruiRingkasan(points);
                    return;
                }

                const radius = ukuranTitik(points.length);
                const labels = points.map((p) => fmtJam(p.t));
                const dataAir = points.map((p) => p.air);
                const dataKeruh = points.map((p) => p.keruh);

                if (chartAir) {
                    chartAir.data.labels = labels;
                    chartAir.data.datasets[0].data = dataAir;
                    chartAir.data.datasets[0].pointRadius = radius;
                    chartAir.update();
                }
                if (chartKeruh) {
                    chartKeruh.data.labels = labels;
                    chartKeruh.data.datasets[0].data = dataKeruh;
                    chartKeruh.data.datasets[0].pointRadius = radius;
                    chartKeruh.update();
                }
                perbaruiRingkasan(points);
            };

            const cekDanMulaiHariBaruWita = () => {
                const tglSekarang = getTanggalWitaSekarang();
                if (tglSekarang === hariAktifWita) return false;

                hariAktifWita = tglSekarang;
                dataAwalServer = [];
                points = [];
                simpanTitik(points, hariAktifWita);
                renderUlangChart();
                if (statusSimpanGrafik) {
                    statusSimpanGrafik.textContent = `Siklus hari baru (${hariAktifWita} WITA) dimulai · Tersimpan tetap`;
                }
                return true;
            };

            const inisialisasiGrafik = () => {
                if (typeof Chart === 'undefined') return false;

                if (fallbackAir) fallbackAir.classList.remove('is-visible');
                if (fallbackKeruh) fallbackKeruh.classList.remove('is-visible');

                try {
                    localStorage.removeItem('raidas_beranda_grafik_v1');
                    localStorage.removeItem('raidas_beranda_grafik_v2');
                    localStorage.removeItem('raidas_beranda_grafik_1m_v3');
                    localStorage.removeItem('raidas_beranda_grafik_1m_v4');
                } catch (_) {}

                hariAktifWita = getTanggalWitaSekarang();
                const nowSec = Math.floor(Date.now() / 1000);
                const baseMenit = bucketMenit(nowSec) * INTERVAL_DETIK;
                const airAwalDom = parseAngkaDom('[data-bind="air"]');
                const keruhDomAwal = parseAngkaDom('[data-bind="keruh"]');
                const keruhAwal = (keruhDomAwal !== null && keruhDomAwal >= 0) ? keruhDomAwal : null;

                const tersimpan = muatTitikTersimpan(hariAktifWita);
                const kandidatAwal = [...dataAwalServer, ...tersimpan];

                if (!kandidatAwal.length) {
                    kandidatAwal.push({
                        t: baseMenit,
                        air: airAwalDom,
                        keruh: keruhAwal,
                    });
                }

                points = gabungTitikMenit(kandidatAwal, hariAktifWita);
                simpanTitik(points, hariAktifWita);

                if (canvasAir) {
                    if (chartAir) chartAir.destroy();
                    const ctxAir = canvasAir.getContext('2d');
                    const gradAir = ctxAir.createLinearGradient(0, 0, 0, 240);
                    gradAir.addColorStop(0, 'rgba(56, 189, 248, 0.30)');
                    gradAir.addColorStop(1, 'rgba(56, 189, 248, 0.02)');

                    chartAir = new Chart(ctxAir, {
                        type: 'line',
                        data: {
                            labels: points.map((p) => fmtJam(p.t)),
                            datasets: [{
                                label: 'Ketinggian Air (cm)',
                                data: points.map((p) => p.air),
                                borderColor: '#38bdf8',
                                backgroundColor: gradAir,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: ukuranTitik(points.length),
                                pointHoverRadius: 5,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    padding: 10,
                                    cornerRadius: 10,
                                    callbacks: {
                                        title: (items) => {
                                            const lbl = items?.[0]?.label ?? '';
                                            return lbl ? `${lbl} WITA` : '';
                                        },
                                        label: (ctx) => ctx.parsed.y !== null && ctx.parsed.y !== undefined
                                            ? `${fmtAngka(ctx.parsed.y)} cm`
                                            : 'Belum ada data',
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: {
                                        autoSkip: true,
                                        maxTicksLimit: 6,
                                        maxRotation: 0,
                                        minRotation: 0,
                                        color: '#94a3b8',
                                    },
                                },
                                y: {
                                    position: 'left',
                                    beginAtZero: true,
                                    suggestedMax: 40,
                                    grid: { color: 'rgba(148, 163, 184, 0.14)' },
                                    ticks: {
                                        color: '#94a3b8',
                                        callback: (v) => `${fmtAngka(v)} cm`,
                                    },
                                },
                            },
                        },
                    });
                }

                if (canvasKeruh) {
                    if (chartKeruh) chartKeruh.destroy();
                    const ctxKeruh = canvasKeruh.getContext('2d');
                    const gradKeruh = ctxKeruh.createLinearGradient(0, 0, 0, 240);
                    gradKeruh.addColorStop(0, 'rgba(245, 158, 11, 0.30)');
                    gradKeruh.addColorStop(1, 'rgba(245, 158, 11, 0.02)');

                    chartKeruh = new Chart(ctxKeruh, {
                        type: 'line',
                        data: {
                            labels: points.map((p) => fmtJam(p.t)),
                            datasets: [{
                                label: 'Tingkat Kekeruhan (ADC / NTU)',
                                data: points.map((p) => p.keruh),
                                borderColor: '#f59e0b',
                                backgroundColor: gradKeruh,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: ukuranTitik(points.length),
                                pointHoverRadius: 5,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    padding: 10,
                                    cornerRadius: 10,
                                    callbacks: {
                                        title: (items) => {
                                            const lbl = items?.[0]?.label ?? '';
                                            return lbl ? `${lbl} WITA` : '';
                                        },
                                        label: (ctx) => ctx.parsed.y !== null && ctx.parsed.y !== undefined
                                            ? `${fmtAngka(ctx.parsed.y)} ADC/NTU`
                                            : 'Belum ada data',
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: {
                                        autoSkip: true,
                                        maxTicksLimit: 6,
                                        maxRotation: 0,
                                        minRotation: 0,
                                        color: '#94a3b8',
                                    },
                                },
                                y: {
                                    position: 'left',
                                    beginAtZero: true,
                                    grid: { color: 'rgba(148, 163, 184, 0.14)' },
                                    ticks: {
                                        color: '#94a3b8',
                                        callback: (v) => `${fmtAngka(v)}`,
                                    },
                                },
                            },
                        },
                    });
                }

                perbaruiRingkasan(points);
                return true;
            };

            if (!inisialisasiGrafik()) {
                let percobaan = 0;
                const cek = setInterval(() => {
                    percobaan += 1;
                    if (inisialisasiGrafik()) {
                        clearInterval(cek);
                    } else if (percobaan >= 25) {
                        clearInterval(cek);
                        if (fallbackAir) fallbackAir.classList.add('is-visible');
                        if (fallbackKeruh) fallbackKeruh.classList.add('is-visible');
                    }
                }, 200);
            }

            setInterval(() => {
                cekDanMulaiHariBaruWita();
            }, 5000);

            if (btnResetGrafik) {
                btnResetGrafik.addEventListener('click', () => {
                    try {
                        localStorage.removeItem(STORAGE_KEY);
                        localStorage.removeItem('raidas_beranda_grafik_v1');
                        localStorage.removeItem('raidas_beranda_grafik_v2');
                        localStorage.removeItem('raidas_beranda_grafik_1m_v3');
                        localStorage.removeItem('raidas_beranda_grafik_1m_v4');
                    } catch (_) {}

                    hariAktifWita = getTanggalWitaSekarang();
                    const skrg = Math.floor(Date.now() / 1000);
                    const menitReset = bucketMenit(skrg) * INTERVAL_DETIK;
                    const airKini = parseAngkaDom('[data-bind="air"]');
                    const keruhDomKini = parseAngkaDom('[data-bind="keruh"]');
                    const keruhKini = (keruhDomKini !== null && keruhDomKini >= 0) ? keruhDomKini : null;

                    points = gabungTitikMenit([
                        { t: menitReset, air: airKini, keruh: keruhKini },
                    ], hariAktifWita);
                    simpanTitik(points, hariAktifWita);
                    renderUlangChart();

                    if (statusSimpanGrafik) {
                        statusSimpanGrafik.textContent = 'Riwayat grafik Beranda telah direset & tersimpan tetap mulai titik saat ini';
                    }
                });
            }

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r) return;

                const sec = normalisasiDetik(r.t ?? r.at ?? r.timestamp ?? r.waktu_prediksi ?? Math.floor(Date.now() / 1000))
                    ?? Math.floor(Date.now() / 1000);

                const tglBacaanWita = getTanggalWitaDariDetik(sec);
                const tglSekarangWita = getTanggalWitaSekarang();
                if (tglSekarangWita !== hariAktifWita || tglBacaanWita > hariAktifWita) {
                    hariAktifWita = tglBacaanWita > tglSekarangWita ? tglBacaanWita : tglSekarangWita;
                    dataAwalServer = [];
                    points = [];
                }

                const airDariDom = parseAngkaDom('[data-bind="air"]');
                const keruhDom = parseAngkaDom('[data-bind="keruh"]');
                const keruhDariDom = (keruhDom !== null && keruhDom >= 0) ? keruhDom : null;

                const airNilai = ambilAngkaAir(r) ?? airDariDom;
                const keruhNilai = ambilAngkaKeruh(r) ?? keruhDariDom;
                const levelAirBaru = r.levelAir || tentukanLevelAir(airNilai);

                points = gabungTitikMenit([
                    ...points,
                    { t: sec, air: airNilai, keruh: keruhNilai },
                ], hariAktifWita);

                simpanTitik(points, hariAktifWita);
                renderUlangChart();
                perbaruiRingkasan(points, levelAirBaru);

                if (statusSimpanGrafik) {
                    statusSimpanGrafik.textContent = 'Grafik per 1 menit (WITA) · Tersimpan tetap & mengulang tiap lewat 00:00 WITA';
                }
            });

            const modal = document.getElementById('modalFotoKamera');
            const modalImg = document.getElementById('modalFotoImg');
            const modalJudul = document.getElementById('modalFotoJudul');
            const modalWaktu = document.getElementById('modalFotoWaktu');
            const modalKosong = document.getElementById('modalFotoKosong');

            const tutupModal = () => {
                if (!modal) return;
                modal.hidden = true;
                if (modalImg) {
                    modalImg.removeAttribute('src');
                }
                if (modalKosong) modalKosong.hidden = true;
            };

            document.querySelectorAll('[data-lihat-foto]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!modal || !modalImg) return;
                    if (modalKosong) modalKosong.hidden = true;
                    modalJudul.textContent = btn.dataset.fotoJudul || 'Foto Hasil Kamera';
                    modalWaktu.textContent = btn.dataset.fotoWaktu || '';
                    modalImg.onerror = () => {
                        if (modalKosong) modalKosong.hidden = false;
                    };
                    modalImg.onload = () => {
                        if (modalKosong) modalKosong.hidden = true;
                    };
                    modalImg.src = btn.dataset.fotoUrl || '';
                    modal.hidden = false;
                });
            });

            document.querySelectorAll('[data-tutup-foto]').forEach((el) => {
                el.addEventListener('click', tutupModal);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.hidden) {
                    tutupModal();
                }
            });
        });
    </script>
@endsection