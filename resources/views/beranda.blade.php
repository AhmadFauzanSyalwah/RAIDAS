@extends('layouts.app', [
    'bagian' => 'beranda',
    'judul' => 'Beranda',
    'ket' => 'Kondisi saluran drainase ' . config('raidas.lokasi')
])

@php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil);
    }

    $kelasCnn = $terbaru['kelas'] ?? null;
    $sampahTampil = filled($kelasCnn)
        ? strtoupper((string) $kelasCnn) . (isset($terbaru['prob_berisiko']) ? ' (' . number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%)' : '')
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceCnn = isset($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : null;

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
            height: 265px;
            width: 100%;
            padding: 10px 6px 4px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(59, 130, 246, 0.06) 0%, rgba(15, 23, 42, 0.02) 100%);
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
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            border: 1px solid rgba(148, 163, 184, 0.25);
            background: rgba(148, 163, 184, 0.08);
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
            opacity: 0.8;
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
                    {{ $waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data' }}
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
                    <span data-bind="air">
                        {{ \App\Support\Klasifikasi::angka($terbaru['air'] ?? null) }}
                    </span>
                    <small> cm</small>
                </div>

                <div class="s">
                    Status sensor:
                    <span data-bind="status-sensor-air">
                        {{ $terbaru['status_sensor_air'] ?? 'Belum tersedia' }}
                    </span>
                </div>

                @include('partials.badge', [
                    'label' => $terbaru['level_air'] ?? null,
                    'bind' => 'level-air'
                ])
            </div>

            {{-- KEKERUHAN AIR --}}
            <div class="c">
                <h3>Nilai sensor kekeruhan</h3>

                <div class="val">
                    <span data-bind="keruh">
                        {{ \App\Support\Klasifikasi::angka($terbaru['nilai_adc'] ?? null) }}
                    </span>
                    <small> ADC</small>
                </div>

                <div class="s">
                    Tegangan ADC:
                    <span data-bind="tegangan-adc">
                        {{ \App\Support\Klasifikasi::angka($terbaru['tegangan_adc'] ?? null) }}
                    </span>
                    V
                </div>

                <div class="s">
                    Status sensor:
                    <span data-bind="status-sensor-keruh">
                        {{ $terbaru['status_sensor_keruh'] ?? 'Belum tersedia' }}
                    </span>
                </div>

                <div class="s">
                    Kategori NTU belum tersedia karena sensor belum dikalibrasi.
                </div>
            </div>

            {{-- SAMPAH DAN PENCAHAYAAN --}}
            <div class="c">
                <h3>Penumpukan sampah</h3>

                <div class="val" data-bind="level-sampah-teks">
                    {{ $sampahTampil }}
                </div>

                @if ($confidenceCnn)
                    <div class="s">
                        Confidence CNN: <b data-bind="confidence">{{ $confidenceCnn }}</b>
                    </div>
                @endif

                <span class="bdg nt">
                    Cahaya:
                    <span data-bind="cahaya">
                        {{ $terbaru['cahaya'] ?? '–' }}
                    </span>
                </span>

                <div class="s" style="margin-top:10px">
                    Status lampu:
                    <span data-bind="status-lampu">
                        {{ $terbaru['status_lampu'] ?? 'Belum tersedia' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- 2 GRAFIK TREN (KIRI & KANAN) — SELALU TAMPIL MESKI KOSONG / BELUM NYALA --}}
        <div class="beranda-charts-row">
            {{-- GRAFIK KIRI: ANGKA KETINGGIAN AIR DI KIRI, STATUS DI BAWAH --}}
            <div class="c">
                <div class="head">
                    <div>
                        <h3>Tren ketinggian air</h3>
                        <p class="s">Angka di sumbu kiri (cm), status di bawah grafik</p>
                    </div>
                    <a class="btn d" href="{{ route('air') }}">Detail Air</a>
                </div>

                <div id="grafik-air-wadah">
                    <div class="beranda-chart-box">
                        <canvas id="canvasGrafikAir" aria-label="Grafik tren ketinggian air"></canvas>
                    </div>
                    <div class="beranda-pills">
                        <span class="beranda-pill">
                            <span class="beranda-dot beranda-dot--air"></span>
                            <span id="ringkas-air">Angka: –</span>
                        </span>
                        <span class="beranda-pill">
                            <span id="status-air-bawah">Status: Menunggu data / belum nyala</span>
                        </span>
                    </div>
                </div>
            </div>

            {{-- GRAFIK KANAN: ANGKA KEKERUHAN DI KIRI, STATUS DI BAWAH --}}
            <div class="c">
                <div class="head">
                    <div>
                        <h3>Tren tingkat kekeruhan</h3>
                        <p class="s">Angka di sumbu kiri (NTU), status di bawah grafik</p>
                    </div>
                    <a class="btn d" href="{{ route('pratinjau') }}">Pratinjau Penuh</a>
                </div>

                <div id="grafik-keruh-wadah">
                    <div class="beranda-chart-box">
                        <canvas id="canvasGrafikKeruh" aria-label="Grafik tren tingkat kekeruhan"></canvas>
                    </div>
                    <div class="beranda-pills">
                        <span class="beranda-pill">
                            <span class="beranda-dot beranda-dot--keruh"></span>
                            <span id="ringkas-keruh">Angka: –</span>
                        </span>
                        <span class="beranda-pill">
                            <span id="status-keruh-bawah">Status: Menunggu data / belum nyala</span>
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
                                    <td>{{ $item['waktu']->translatedFormat('j M, H:i:s') }}</td>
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
                                                data-foto-waktu="{{ $item['waktu']->translatedFormat('j M Y, H:i:s') }}"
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onerror="var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.3/dist/chart.umd.min.js';document.head.appendChild(s);"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvasAir = document.getElementById('canvasGrafikAir');
            const canvasKeruh = document.getElementById('canvasGrafikKeruh');
            const ringkasAir = document.getElementById('ringkas-air');
            const statusAirBawah = document.getElementById('status-air-bawah');
            const ringkasKeruh = document.getElementById('ringkas-keruh');
            const statusKeruhBawah = document.getElementById('status-keruh-bawah');

            const infoStatusAir = (cm) => {
                if (cm === null || cm === undefined || !Number.isFinite(Number(cm))) return null;
                const val = Number(cm);
                if (val <= 10) return 'Aman';
                if (val <= 20) return 'Waspada';
                if (val <= 30) return 'Siaga';
                return 'Bahaya';
            };

            const infoKekeruhan = (ntu) => {
                if (ntu === null || ntu === undefined || !Number.isFinite(Number(ntu))) return null;
                const val = Number(ntu);
                if (val <= 25) return { kategori: 'Jernih', status: 'Normal' };
                if (val <= 50) return { kategori: 'Sedang', status: 'Waspada' };
                if (val <= 100) return { kategori: 'Keruh', status: 'Bahaya' };
                return { kategori: 'Sangat keruh', status: 'Kritis' };
            };

            const fmtJam = (detik) => {
                const d = new Date(Number(detik) * 1000);
                return d.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                });
            };

            const fmtAngka = (val) => new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 1,
            }).format(val);

            const inisialisasiGrafik = () => {
                if (typeof Chart === 'undefined') return false;

                const rawData = @json($deretAman);
                const nowSec = Math.floor(Date.now() / 1000);
                const points = Array.isArray(rawData) && rawData.length
                    ? rawData.filter((p) => p && Number.isFinite(Number(p.t)))
                    : [
                        { t: nowSec - 1800, air: null, keruh: null },
                        { t: nowSec - 900, air: null, keruh: null },
                        { t: nowSec, air: null, keruh: null },
                    ];

                let chartAir = null;
                let chartKeruh = null;

                const perbaruiRingkasan = (list) => {
                    const airVals = list
                        .map((p) => p.air)
                        .filter((v) => v !== null && v !== undefined && Number.isFinite(Number(v)))
                        .map(Number);

                    if (ringkasAir) {
                        ringkasAir.textContent = airVals.length
                            ? `Angka: ${fmtAngka(airVals[airVals.length - 1])} cm`
                            : 'Angka: – cm';
                    }
                    if (statusAirBawah) {
                        const stAir = airVals.length ? infoStatusAir(airVals[airVals.length - 1]) : null;
                        statusAirBawah.textContent = `Status: ${stAir || 'Menunggu data / belum nyala'}`;
                    }

                    const keruhVals = list
                        .map((p) => p.keruh)
                        .filter((v) => v !== null && v !== undefined && Number.isFinite(Number(v)))
                        .map(Number);

                    if (ringkasKeruh) {
                        ringkasKeruh.textContent = keruhVals.length
                            ? `Angka: ${fmtAngka(keruhVals[keruhVals.length - 1])} NTU`
                            : 'Angka: – NTU';
                    }
                    if (statusKeruhBawah) {
                        const infoK = keruhVals.length ? infoKekeruhan(keruhVals[keruhVals.length - 1]) : null;
                        statusKeruhBawah.textContent = infoK
                            ? `Status: ${infoK.kategori} · ${infoK.status}`
                            : 'Status: Menunggu data / belum nyala';
                    }
                };

                perbaruiRingkasan(points);

                if (canvasAir) {
                    const airAngkaSeries = points.map((p) =>
                        p.air !== null && p.air !== undefined && Number.isFinite(Number(p.air))
                            ? Number(p.air)
                            : null
                    );

                    const ctxAir = canvasAir.getContext('2d');
                    const gradAir = ctxAir.createLinearGradient(0, 0, 0, 240);
                    gradAir.addColorStop(0, 'rgba(56, 189, 248, 0.28)');
                    gradAir.addColorStop(1, 'rgba(56, 189, 248, 0.0)');

                    chartAir = new Chart(ctxAir, {
                        type: 'line',
                        data: {
                            labels: points.map((p) => fmtJam(p.t)),
                            datasets: [{
                                label: 'Ketinggian Air (cm)',
                                data: airAngkaSeries,
                                borderColor: '#38bdf8',
                                backgroundColor: gradAir,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: 3.5,
                                pointHoverRadius: 6,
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
                                        label: (ctx) => ctx.parsed.y !== null && ctx.parsed.y !== undefined
                                            ? `${fmtAngka(ctx.parsed.y)} cm`
                                            : 'Belum ada data / belum nyala',
                                    },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { maxTicksLimit: 7 } },
                                y: {
                                    position: 'left',
                                    suggestedMin: 0,
                                    suggestedMax: 40,
                                    grid: { color: 'rgba(148, 163, 184, 0.14)' },
                                    ticks: { callback: (v) => `${v} cm` },
                                },
                            },
                        },
                    });
                }

                if (canvasKeruh) {
                    const keruhAngkaSeries = points.map((p) =>
                        p.keruh !== null && p.keruh !== undefined && Number.isFinite(Number(p.keruh))
                            ? Number(p.keruh)
                            : null
                    );

                    const ctxKeruh = canvasKeruh.getContext('2d');
                    const gradKeruh = ctxKeruh.createLinearGradient(0, 0, 0, 240);
                    gradKeruh.addColorStop(0, 'rgba(245, 158, 11, 0.28)');
                    gradKeruh.addColorStop(1, 'rgba(245, 158, 11, 0.0)');

                    chartKeruh = new Chart(ctxKeruh, {
                        type: 'line',
                        data: {
                            labels: points.map((p) => fmtJam(p.t)),
                            datasets: [{
                                label: 'Tingkat Kekeruhan (NTU)',
                                data: keruhAngkaSeries,
                                borderColor: '#f59e0b',
                                backgroundColor: gradKeruh,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: 3.5,
                                pointHoverRadius: 6,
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
                                        label: (ctx) => ctx.parsed.y !== null && ctx.parsed.y !== undefined
                                            ? `${fmtAngka(ctx.parsed.y)} NTU`
                                            : 'Belum ada data / belum nyala',
                                    },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { maxTicksLimit: 7 } },
                                y: {
                                    position: 'left',
                                    suggestedMin: 0,
                                    suggestedMax: 120,
                                    grid: { color: 'rgba(148, 163, 184, 0.14)' },
                                    ticks: { callback: (v) => `${v} NTU` },
                                },
                            },
                        },
                    });
                }

                window.addEventListener('raidas:reading', (e) => {
                    const r = e.detail;
                    if (!r || !Number.isFinite(Number(r.t))) return;
                    const teksAir = document.querySelector('[data-bind="air"]')?.textContent?.replace(',', '.').trim();
                    const airDariDom = teksAir && Number.isFinite(Number(teksAir)) ? Number(teksAir) : null;
                    const itemBaru = {
                        t: Number(r.t),
                        air: r.air ?? airDariDom,
                        keruh: r.turb ?? null,
                    };
                    points.push(itemBaru);
                    if (points.length > 40) points.shift();
                    perbaruiRingkasan(points);

                    if (chartAir) {
                        chartAir.data.labels = points.map((p) => fmtJam(p.t));
                        chartAir.data.datasets[0].data = points.map((p) =>
                            p.air !== null && p.air !== undefined && Number.isFinite(Number(p.air))
                                ? Number(p.air)
                                : null
                        );
                        chartAir.update();
                    }

                    if (chartKeruh) {
                        chartKeruh.data.labels = points.map((p) => fmtJam(p.t));
                        chartKeruh.data.datasets[0].data = points.map((p) =>
                            p.keruh !== null && p.keruh !== undefined && Number.isFinite(Number(p.keruh))
                                ? Number(p.keruh)
                                : null
                        );
                        chartKeruh.update();
                    }
                });

                return true;
            };

            if (!inisialisasiGrafik()) {
                let percobaan = 0;
                const cek = setInterval(() => {
                    percobaan += 1;
                    if (inisialisasiGrafik() || percobaan >= 20) {
                        clearInterval(cek);
                    }
                }, 200);
            }

            const btnAmbil = document.querySelector('[data-aksi="ambil"]');
            const statusAmbil = document.querySelector('[data-ambil-status]');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (btnAmbil) {
                btnAmbil.addEventListener('click', async () => {
                    btnAmbil.disabled = true;
                    if (statusAmbil) {
                        statusAmbil.textContent = 'Mengirim perintah ambil foto...';
                    }

                    try {
                        const resp = await fetch('{{ route("beranda.ambil") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ device_id: 'esp32-01' }),
                        });

                        const json = await resp.json();
                        if (statusAmbil) {
                            statusAmbil.textContent = json.pesan || (resp.ok ? 'Perintah terkirim.' : 'Gagal mengirim perintah.');
                        }

                        if (resp.ok) {
                            setTimeout(() => {
                                window.location.reload();
                            }, 5000);
                        }
                    } catch (err) {
                        if (statusAmbil) {
                            statusAmbil.textContent = 'Terjadi kesalahan jaringan saat mengirim perintah.';
                        }
                    } finally {
                        setTimeout(() => {
                            btnAmbil.disabled = false;
                        }, 2000);
                    }
                });
            }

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