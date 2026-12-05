@extends('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Kekeruhan Air',
    'ket' => 'Pemantauan tingkat kekeruhan air dan pembacaan ADC sensor',
])
@use('App\Support\Klasifikasi')

@php
    $terbaruAman = is_array($terbaru ?? null) ? $terbaru : [];
    $deretAman = is_array($deret ?? null) ? $deret : [];

    $rawAdc = $terbaruAman['nilai_adc']
        ?? ($terbaruAman['keruh']
        ?? ($terbaruAman['kekeruhan']
        ?? ($terbaruAman['turb']
        ?? ($terbaruAman['adc'] ?? null))));

    $angkaAdcAwal = ($rawAdc !== null && $rawAdc !== '' && is_numeric($rawAdc))
        ? Klasifikasi::angka((float) $rawAdc)
        : '0';

    $statusSensorAwal = $terbaruAman['status_sensor_keruh']
        ?? ($terbaruAman['status_keruh'] ?? 'NORMAL');
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaruAman ?: null])

    <style>
        .kekeruhan-wrap .bdg--lg {
            display: inline-block;
            font-size: 16.5px !important;
            font-weight: 700 !important;
            padding: 7px 18px !important;
            border-radius: 999px;
            letter-spacing: 0.01em;
            margin-top: 8px;
        }
        .kekeruhan-chart-box {
            position: relative;
            height: 270px;
            min-height: 270px;
            width: 100%;
            padding: 10px 8px 6px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.08) 0%, rgba(15, 23, 42, 0.02) 100%);
        }
        .kekeruhan-chart-box canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
        }
        .kekeruhan-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .kekeruhan-pill {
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
        .kekeruhan-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            background: #f59e0b;
            box-shadow: 0 0 8px rgba(245, 158, 11, 0.65);
        }
    </style>

    <div class="kekeruhan-wrap">
        <div class="c" id="kekeruhan">
            <div class="head">
                <h3>Kekeruhan air</h3>
                <a class="btn d" href="{{ route('air') }}">Lihat Ketinggian Air</a>
            </div>

            <div class="val">
                <span data-bind="nilai-adc">
                    {{ $angkaAdcAwal }}
                </span>
                <small> ADC</small>
            </div>

            <div class="s">
                Tegangan ADC:
                {{ Klasifikasi::angka(isset($terbaruAman['tegangan_adc']) ? (float) $terbaruAman['tegangan_adc'] : null) }}
                V
            </div>

            <div class="s">
                Tegangan sensor:
                {{ Klasifikasi::angka(isset($terbaruAman['tegangan_sensor']) ? (float) $terbaruAman['tegangan_sensor'] : null) }}
                V
            </div>

            <div style="margin-top:8px">
                <span
                    class="bdg {{ Klasifikasi::kelasBadge($statusSensorAwal) }} bdg--lg"
                    data-bind="status-sensor-keruh"
                >
                    {{ $statusSensorAwal }}
                </span>
            </div>
        </div>

        {{-- Grafik Kekeruhan Air (Disamakan dengan Beranda) --}}
        <div class="c p" style="margin-top:16px">
            <div class="head">
                <div>
                    <h3>Tren tingkat kekeruhan</h3>
                    <p class="s">Angka di sumbu kiri (ADC), status di bawah grafik</p>
                </div>
                <button type="button" class="btn d" id="btnResetGrafikKeruh">Reset Grafik</button>
            </div>

            <div id="grafik-keruh-wadah">
                <div class="kekeruhan-chart-box">
                    <canvas id="canvasGrafikKeruh" aria-label="Grafik tren tingkat kekeruhan"></canvas>
                </div>
                <div class="kekeruhan-pills">
                    <span class="kekeruhan-pill">
                        <span class="kekeruhan-dot"></span>
                        <span id="ringkas-keruh">Angka: {{ $angkaAdcAwal }} ADC</span>
                    </span>
                    <span class="kekeruhan-pill">
                        <span id="status-keruh-bawah">Status: {{ $statusSensorAwal }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onerror="var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.3/dist/chart.umd.min.js';document.head.appendChild(s);"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const KUNCI_HISTORI = 'raidas_beranda_grafik_v1';
            const MAKS_TITIK = 60;

            const canvasKeruh = document.getElementById('canvasGrafikKeruh');
            const ringkasKeruh = document.getElementById('ringkas-keruh');
            const statusKeruhBawah = document.getElementById('status-keruh-bawah');
            const btnReset = document.getElementById('btnResetGrafikKeruh');

            const parseAngkaFleksibel = (raw) => {
                if (raw === null || raw === undefined || raw === '') return null;
                if (typeof raw === 'number') return Number.isFinite(raw) ? raw : null;

                const str = String(raw).trim();
                if (!str || str === '–' || str === '-') return null;

                // Format ribuan titik + desimal koma (misal: 1.785,5) vs ribuan titik (misal: 1.785)
                let normalized = str;
                if (str.includes(',') && str.includes('.')) {
                    normalized = str.replace(/\./g, '').replace(',', '.');
                } else if (str.includes(',')) {
                    normalized = str.replace(',', '.');
                } else if (/^\d{1,3}(\.\d{3})+$/.test(str)) {
                    normalized = str.replace(/\./g, '');
                }

                const num = Number(normalized);
                return Number.isFinite(num) ? num : null;
            };

            const ratakanObjek = (item) => {
                if (!item || typeof item !== 'object') return {};
                return {
                    ...(item.data && typeof item.data === 'object' ? item.data : {}),
                    ...(item.sensor && typeof item.sensor === 'object' ? item.sensor : {}),
                    ...(item.reading && typeof item.reading === 'object' ? item.reading : {}),
                    ...item,
                };
            };

            const normalisasiWaktu = (t) => {
                if (t === null || t === undefined || t === '') return null;
                if (typeof t === 'string' && Number.isNaN(Number(t))) {
                    const parsedMs = Date.parse(t);
                    return Number.isFinite(parsedMs) ? Math.floor(parsedMs / 1000) : null;
                }
                const num = Number(t);
                if (!Number.isFinite(num)) return null;
                return num > 1e11 ? Math.floor(num / 1000) : num;
            };

            const ambilAir = (item) => {
                const obj = ratakanObjek(item);
                const keys = ['air', 'water', 'tinggi_air', 'level_air'];
                for (const k of keys) {
                    const val = parseAngkaFleksibel(obj[k]);
                    if (val !== null) return val;
                }
                return null;
            };

            const ambilNilaiKeruh = (item) => {
                const obj = ratakanObjek(item);
                const keys = ['nilai_adc', 'keruh', 'kekeruhan', 'turb', 'turbidity', 'adc', 'ntu'];
                for (const k of keys) {
                    const val = parseAngkaFleksibel(obj[k]);
                    if (val !== null) return val;
                }
                return null;
            };

            const bacaHistoriLokal = () => {
                try {
                    const raw = localStorage.getItem(KUNCI_HISTORI);
                    const parsed = raw ? JSON.parse(raw) : [];
                    if (!Array.isArray(parsed)) return [];
                    return parsed
                        .map((p) => {
                            const obj = ratakanObjek(p);
                            const t = normalisasiWaktu(obj.t ?? obj.at ?? obj.timestamp);
                            if (!Number.isFinite(t)) return null;
                            return { t, air: ambilAir(obj), keruh: ambilNilaiKeruh(obj) };
                        })
                        .filter(Boolean);
                } catch (_) {
                    return [];
                }
            };

            const simpanHistoriLokal = (list) => {
                try {
                    localStorage.setItem(KUNCI_HISTORI, JSON.stringify(list.slice(-MAKS_TITIK)));
                } catch (_) {}
            };

            const gabungHistori = (serverList, lokalList) => {
                const semua = [...serverList, ...lokalList].sort((a, b) => a.t - b.t);
                const unik = [];
                for (const titik of semua) {
                    const terakhir = unik[unik.length - 1];
                    if (terakhir && Math.abs(titik.t - terakhir.t) < 3) {
                        unik[unik.length - 1] = {
                            t: titik.t,
                            air: titik.air ?? terakhir.air,
                            keruh: titik.keruh ?? terakhir.keruh,
                        };
                    } else {
                        unik.push(titik);
                    }
                }
                return unik.slice(-MAKS_TITIK);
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
                maximumFractionDigits: 2,
            }).format(val);

            const inisialisasiGrafik = () => {
                if (typeof Chart === 'undefined') return false;

                const rawData = @json($deretAman);
                const terbaruServer = @json($terbaruAman);
                const nowSec = Math.floor(Date.now() / 1000);

                const serverPoints = Array.isArray(rawData)
                    ? rawData
                        .map((p) => {
                            const obj = ratakanObjek(p);
                            const t = normalisasiWaktu(obj.t ?? obj.at ?? obj.timestamp);
                            if (!Number.isFinite(t)) return null;
                            return { t, air: ambilAir(obj), keruh: ambilNilaiKeruh(obj) };
                        })
                        .filter(Boolean)
                    : [];

                const adcDomAwal = parseAngkaFleksibel(document.querySelector('[data-bind="nilai-adc"]')?.textContent);
                const adcServerAwal = ambilNilaiKeruh(terbaruServer) ?? adcDomAwal ?? 0;
                const airServerAwal = ambilAir(terbaruServer) ?? 0;

                let points = gabungHistori(serverPoints, bacaHistoriLokal());
                if (!points.length) {
                    points = [
                        { t: nowSec - 600, air: airServerAwal, keruh: adcServerAwal },
                        { t: nowSec, air: airServerAwal, keruh: adcServerAwal },
                    ];
                }
                simpanHistoriLokal(points);

                let chartKeruh = null;

                const perbaruiRingkasan = (list) => {
                    const keruhVals = list
                        .map(ambilNilaiKeruh)
                        .filter((v) => v !== null);

                    const adcTerakhir = keruhVals.length
                        ? keruhVals[keruhVals.length - 1]
                        : (parseAngkaFleksibel(document.querySelector('[data-bind="nilai-adc"]')?.textContent) ?? 0);

                    const statusAktif = document.querySelector('[data-bind="status-sensor-keruh"]')?.textContent?.trim()
                        || '{{ $statusSensorAwal }}';

                    const bindAdcEl = document.querySelector('[data-bind="nilai-adc"]');
                    if (bindAdcEl && (!bindAdcEl.textContent || bindAdcEl.textContent.trim() === '0') && adcTerakhir > 0) {
                        bindAdcEl.textContent = fmtAngka(adcTerakhir);
                    }

                    if (ringkasKeruh) {
                        ringkasKeruh.textContent = `Angka: ${fmtAngka(adcTerakhir)} ADC`;
                    }
                    if (statusKeruhBawah) {
                        statusKeruhBawah.textContent = `Status: ${statusAktif}`;
                    }
                };

                const renderChart = () => {
                    perbaruiRingkasan(points);
                    if (!chartKeruh) return;
                    chartKeruh.data.labels = points.map((p) => fmtJam(p.t));
                    chartKeruh.data.datasets[0].data = points.map(ambilNilaiKeruh);
                    chartKeruh.update();
                };

                if (canvasKeruh) {
                    const ctxKeruh = canvasKeruh.getContext('2d');
                    const gradKeruh = ctxKeruh.createLinearGradient(0, 0, 0, 240);
                    gradKeruh.addColorStop(0, 'rgba(245, 158, 11, 0.30)');
                    gradKeruh.addColorStop(1, 'rgba(245, 158, 11, 0.02)');

                    chartKeruh = new Chart(ctxKeruh, {
                        type: 'line',
                        data: {
                            labels: points.map((p) => fmtJam(p.t)),
                            datasets: [{
                                label: 'Tingkat Kekeruhan (ADC)',
                                data: points.map(ambilNilaiKeruh),
                                borderColor: '#f59e0b',
                                backgroundColor: gradKeruh,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: 4,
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
                                            ? `${fmtAngka(ctx.parsed.y)} ADC`
                                            : 'Belum ada data / belum nyala',
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: { maxTicksLimit: 7, color: '#94a3b8' },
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

                if (btnReset) {
                    btnReset.addEventListener('click', () => {
                        try {
                            localStorage.removeItem(KUNCI_HISTORI);
                        } catch (_) {}
                        const skrg = Math.floor(Date.now() / 1000);
                        points = serverPoints.length
                            ? gabungHistori(serverPoints, [])
                            : [
                                { t: skrg - 600, air: airServerAwal, keruh: adcServerAwal },
                                { t: skrg, air: airServerAwal, keruh: adcServerAwal },
                            ];
                        simpanHistoriLokal(points);
                        renderChart();
                    });
                }

                window.addEventListener('raidas:reading', (e) => {
                    const obj = ratakanObjek(e.detail);
                    if (!obj || Object.keys(obj).length === 0) return;

                    const ts = normalisasiWaktu(obj.t ?? obj.at ?? obj.timestamp) ?? Math.floor(Date.now() / 1000);
                    const adcDariDom = parseAngkaFleksibel(document.querySelector('[data-bind="nilai-adc"]')?.textContent);
                    const nilaiKeruh = ambilNilaiKeruh(obj) ?? adcDariDom ?? 0;
                    const nilaiAir = ambilAir(obj) ?? 0;

                    if (nilaiKeruh > 0) {
                        const bindAdcEl = document.querySelector('[data-bind="nilai-adc"]');
                        if (bindAdcEl) bindAdcEl.textContent = fmtAngka(nilaiKeruh);
                    }

                    points = gabungHistori(points, [{ t: ts, air: nilaiAir, keruh: nilaiKeruh }]);
                    simpanHistoriLokal(points);
                    renderChart();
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
        });
    </script>
@endsection