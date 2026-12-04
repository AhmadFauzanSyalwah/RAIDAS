@extends('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Kekeruhan Air',
    'ket' => 'Pemantauan tingkat kekeruhan air dan pembacaan ADC sensor',
])
@use('App\Support\Klasifikasi')

@php
    $deretAman = is_array($deret ?? null) ? $deret : [];
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <style>
        .kekeruhan-chart-box {
            position: relative;
            height: 265px;
            width: 100%;
            padding: 10px 6px 4px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(245, 158, 11, 0.08) 0%, rgba(15, 23, 42, 0.02) 100%);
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
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            border: 1px solid rgba(148, 163, 184, 0.25);
            background: rgba(148, 163, 184, 0.08);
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

    <div class="c" id="kekeruhan">
        <div class="head">
            <h3>Kekeruhan air</h3>
            <a class="btn d" href="{{ route('air') }}">Lihat Ketinggian Air</a>
        </div>

        <div class="val">
            <span data-bind="nilai-adc">
                {{ Klasifikasi::angka(isset($terbaru['nilai_adc']) ? (float) $terbaru['nilai_adc'] : null) }}
            </span>
            <small> ADC</small>
        </div>

        <div class="s">
            Tegangan ADC:
            {{ Klasifikasi::angka(isset($terbaru['tegangan_adc']) ? (float) $terbaru['tegangan_adc'] : null) }}
            V
        </div>

        <div class="s">
            Tegangan sensor:
            {{ Klasifikasi::angka(isset($terbaru['tegangan_sensor']) ? (float) $terbaru['tegangan_sensor'] : null) }}
            V
        </div>

        <div class="s">
            Status sensor:
            <span data-bind="status-sensor-keruh">
                {{ $terbaru['status_sensor_keruh'] ?? 'Belum tersedia' }}
            </span>
        </div>

        <div class="s">
            Nilai NTU belum tersedia karena sensor belum dikalibrasi.
        </div>
    </div>

    {{-- Grafik Kekeruhan Air (Model Beranda) --}}
    <div class="c p" style="margin-top:16px">
        <div class="head">
            <div>
                <h3>Tren tingkat kekeruhan</h3>
                <p class="s">Angka di sumbu kiri (NTU), status di bawah grafik</p>
            </div>
        </div>

        <div id="grafik-keruh-wadah">
            <div class="kekeruhan-chart-box">
                <canvas id="canvasGrafikKeruh" aria-label="Grafik tren tingkat kekeruhan"></canvas>
            </div>
            <div class="kekeruhan-pills">
                <span class="kekeruhan-pill">
                    <span class="kekeruhan-dot"></span>
                    <span id="ringkas-keruh">Angka: –</span>
                </span>
                <span class="kekeruhan-pill">
                    <span id="status-keruh-bawah">Status: Menunggu data / belum nyala</span>
                </span>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onerror="var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.3/dist/chart.umd.min.js';document.head.appendChild(s);"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvasKeruh = document.getElementById('canvasGrafikKeruh');
            const ringkasKeruh = document.getElementById('ringkas-keruh');
            const statusKeruhBawah = document.getElementById('status-keruh-bawah');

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

            const ambilNilaiKeruh = (p) => {
                const kandidat = p?.keruh ?? p?.nilai_adc ?? null;
                return kandidat !== null && kandidat !== undefined && Number.isFinite(Number(kandidat))
                    ? Number(kandidat)
                    : null;
            };

            const inisialisasiGrafik = () => {
                if (typeof Chart === 'undefined') return false;

                const rawData = @json($deretAman);
                const nowSec = Math.floor(Date.now() / 1000);
                const points = Array.isArray(rawData) && rawData.length
                    ? rawData.filter((p) => p && Number.isFinite(Number(p.t)))
                    : [
                        { t: nowSec - 1800, keruh: null },
                        { t: nowSec - 900, keruh: null },
                        { t: nowSec, keruh: null },
                    ];

                let chartKeruh = null;

                const perbaruiRingkasan = (list) => {
                    const keruhVals = list
                        .map(ambilNilaiKeruh)
                        .filter((v) => v !== null);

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

                if (canvasKeruh) {
                    const keruhAngkaSeries = points.map(ambilNilaiKeruh);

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
                    const teksAdc = document.querySelector('[data-bind="nilai-adc"]')?.textContent?.replace(',', '.').trim();
                    const adcDariDom = teksAdc && Number.isFinite(Number(teksAdc)) ? Number(teksAdc) : null;
                    points.push({
                        t: Number(r.t),
                        keruh: r.turb ?? adcDariDom,
                    });
                    if (points.length > 40) points.shift();
                    perbaruiRingkasan(points);

                    if (chartKeruh) {
                        chartKeruh.data.labels = points.map((p) => fmtJam(p.t));
                        chartKeruh.data.datasets[0].data = points.map(ambilNilaiKeruh);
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
        });
    </script>
@endsection