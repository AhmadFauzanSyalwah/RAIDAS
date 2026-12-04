@extends('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Ketinggian Air',
    'ket' => 'Pemantauan ketinggian air dan grafik 24 jam terakhir',
])
@use('App\Support\Klasifikasi')

@php
    $deretAman = is_array($deret ?? null) ? $deret : [];
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <style>
        .ketinggian-chart-box {
            position: relative;
            height: 265px;
            width: 100%;
            padding: 10px 6px 4px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(59, 130, 246, 0.06) 0%, rgba(15, 23, 42, 0.02) 100%);
        }
        .ketinggian-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .ketinggian-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            border: 1px solid rgba(148, 163, 184, 0.25);
            background: rgba(148, 163, 184, 0.08);
        }
        .ketinggian-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            background: #38bdf8;
            box-shadow: 0 0 8px rgba(56, 189, 248, 0.65);
        }
    </style>

    <div class="c" id="ketinggian">
        <div class="head">
            <h3>Ketinggian air</h3>
            <a class="btn d" href="{{ route('air.kekeruhan') }}">Lihat Kekeruhan Air</a>
        </div>

        <div class="val">
            <span data-bind="air">
                {{ Klasifikasi::angka($terbaru['air'] ?? null) }}
            </span>
            <small> cm</small>
        </div>

        <div class="s">
            Sensor ultrasonik AJ-SR04M
        </div>

        <div class="s">
            Status sensor:
            <span data-bind="status-sensor-air">
                {{ $terbaru['status_sensor_air'] ?? 'Belum tersedia' }}
            </span>
        </div>

        <div class="s">
            Status air:
            <span data-bind="status-air">
                {{ $terbaru['status_air'] ?? 'Belum tersedia' }}
            </span>
        </div>

        @include('partials.badge', [
            'label' => $terbaru['level_air'] ?? null,
            'bind' => 'level-air'
        ])
    </div>

    {{-- Grafik Ketinggian Air (Model Beranda) --}}
    <div class="c p" style="margin-top:16px">
        <div class="head">
            <div>
                <h3>Tren ketinggian air</h3>
                <p class="s">Angka di sumbu kiri (cm), status di bawah grafik</p>
            </div>
        </div>

        <div id="grafik-air-wadah">
            <div class="ketinggian-chart-box">
                <canvas id="canvasGrafikAir" aria-label="Grafik tren ketinggian air"></canvas>
            </div>
            <div class="ketinggian-pills">
                <span class="ketinggian-pill">
                    <span class="ketinggian-dot"></span>
                    <span id="ringkas-air">Angka: –</span>
                </span>
                <span class="ketinggian-pill">
                    <span id="status-air-bawah">Status: Menunggu data / belum nyala</span>
                </span>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onerror="var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.3/dist/chart.umd.min.js';document.head.appendChild(s);"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvasAir = document.getElementById('canvasGrafikAir');
            const ringkasAir = document.getElementById('ringkas-air');
            const statusAirBawah = document.getElementById('status-air-bawah');

            const infoStatusAir = (cm) => {
                if (cm === null || cm === undefined || !Number.isFinite(Number(cm))) return null;
                const val = Number(cm);
                if (val <= 10) return 'Aman';
                if (val <= 20) return 'Waspada';
                if (val <= 30) return 'Siaga';
                return 'Bahaya';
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
                        { t: nowSec - 1800, air: null },
                        { t: nowSec - 900, air: null },
                        { t: nowSec, air: null },
                    ];

                let chartAir = null;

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

                window.addEventListener('raidas:reading', (e) => {
                    const r = e.detail;
                    if (!r || !Number.isFinite(Number(r.t))) return;
                    const teksAir = document.querySelector('[data-bind="air"]')?.textContent?.replace(',', '.').trim();
                    const airDariDom = teksAir && Number.isFinite(Number(teksAir)) ? Number(teksAir) : null;
                    points.push({
                        t: Number(r.t),
                        air: r.air ?? airDariDom,
                    });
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