<?php use \App\Support\Klasifikasi; ?>

<?php
    $dataTerbaru = is_array($terbaru ?? null) ? $terbaru : [];
    $dataDeret = $deret ?? collect();

    $kelasCnn = $dataTerbaru['kelas'] ?? null;
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : null;

    $tingkatTampil = (isset($dataTerbaru['prob_berisiko']) && is_numeric($dataTerbaru['prob_berisiko']))
        ? number_format((float) $dataTerbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : ($dataTerbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = (isset($dataTerbaru['confidence']) && is_numeric($dataTerbaru['confidence']))
        ? number_format((float) $dataTerbaru['confidence'] * (abs((float) $dataTerbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $rawAir = $dataTerbaru['air'] ?? null;
    $angkaAirTampil = ($rawAir !== null && $rawAir !== '' && is_numeric($rawAir))
        ? Klasifikasi::angka($rawAir)
        : '0';

    $rawKeruh = $dataTerbaru['keruh'] ?? ($dataTerbaru['nilai_adc'] ?? null);
    $angkaKeruhTampil = ($rawKeruh !== null && $rawKeruh !== '' && is_numeric($rawKeruh))
        ? Klasifikasi::angka($rawKeruh)
        : '0';

    $badgeSampah = $labelKelas ?? ($dataTerbaru['level_sampah'] ?? null);
    $statusAsli = $dataTerbaru['status'] ?? 'Aman';
    $levelKeruh = $dataTerbaru['level_keruh'] ?? null;
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $dataTerbaru ?: null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <style>
        .pratinjau-wrap .bdg--lg {
            font-size: 16px !important;
            font-weight: 700 !important;
            padding: 6px 16px !important;
            border-radius: 999px;
            letter-spacing: 0.01em;
        }
        .pratinjau-chart-box {
            position: relative;
            height: 260px;
            min-height: 260px;
            width: 100%;
            padding: 12px 10px 8px;
            border-radius: 14px;
            border: 1px solid rgba(148, 163, 184, 0.24);
            background: linear-gradient(180deg, rgba(2, 132, 199, 0.06) 0%, rgba(217, 119, 6, 0.03) 100%);
        }
        .pratinjau-chart-box canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
        }
        .pratinjau-legenda {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }
        .pratinjau-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 500;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(148, 163, 184, 0.08);
        }
        .pratinjau-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }
        .pratinjau-dot--air {
            background: #0284c7;
        }
        .pratinjau-dot--adc {
            background: #d97706;
        }
    </style>

    <div class="pratinjau-wrap g g2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));align-items:stretch;gap:14px">
        <div class="stack" style="gap:14px">
            <div class="c p" style="border-radius:12px">
                <div class="head" style="margin-bottom:10px">
                    <div>
                        <h3 style="margin:0">Ketinggian dan kekeruhan air</h3>
                        <p class="s" style="margin:4px 0 0">Titik per 1 menit · Air di sumbu kiri, ADC di sumbu kanan</p>
                    </div>
                    <button type="button" class="btn d" id="btnResetGrafikPratinjau">Reset Grafik</button>
                </div>

                <div class="pratinjau-chart-box">
                    <canvas id="canvasPratinjauGabungan" aria-label="Grafik ketinggian air dan nilai ADC"></canvas>
                </div>

                <div class="pratinjau-legenda">
                    <span class="pratinjau-chip">
                        <span class="pratinjau-dot pratinjau-dot--air"></span>
                        <span id="teksLegendaAir">Ketinggian air (cm)</span>
                    </span>
                    <span class="pratinjau-chip">
                        <span class="pratinjau-dot pratinjau-dot--adc"></span>
                        <span id="teksLegendaAdc">Nilai ADC</span>
                    </span>
                </div>
            </div>

            <div class="c p" style="flex:1;border-radius:12px">
                <h3>Tingkat penumpukan sampah</h3>
                <div class="val" data-bind="level-sampah-teks"><?php echo e($tingkatTampil); ?></div>

                <div class="row">
                    <span>Ketinggian air</span>
                    <b><span data-bind="air"><?php echo e($angkaAirTampil); ?></span> cm</b>
                </div>
                <div class="row">
                    <span>Kekeruhan air</span>
                    <b>
                        <span data-bind="keruh"><?php echo e($angkaKeruhTampil); ?></span> NTU/ADC
                        <?php if(filled($levelKeruh)): ?>
                            (<span data-bind="level-keruh-teks"><?php echo e($levelKeruh); ?></span>)
                        <?php else: ?>
                            <span data-bind="level-keruh-teks"></span>
                        <?php endif; ?>
                    </b>
                </div>
                <div class="row">
                    <span>Pencahayaan</span>
                    <b data-bind="cahaya"><?php echo e($dataTerbaru['cahaya'] ?? '–'); ?></b>
                </div>
            </div>
        </div>

        <div class="c p" style="display:flex;flex-direction:column;justify-content:space-between;border-radius:12px">
            <div>
                <div class="head">
                    <h3>Gambar kondisi saluran (terbaru)</h3>
                    <span class="bdg <?php echo e(Klasifikasi::kelasBadge($statusAsli)); ?> bdg--lg" data-bind="status"><?php echo e($statusAsli); ?></span>
                </div>
                <?php echo $__env->make('partials.kamera', ['t' => $dataTerbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <div class="mini" style="margin-top:12px">
                <div>
                    <div class="s">Status kondisi</div>
                    <span class="bdg <?php echo e(Klasifikasi::kelasBadge($statusAsli)); ?> bdg--lg" data-bind="status"><?php echo e($statusAsli); ?></span>
                </div>
                <div>
                    <div class="s">Confidence CNN</div>
                    <b style="font-size:15px" data-bind="confidence"><?php echo e($confidenceTampil); ?></b>
                </div>
                <div>
                    <div class="s">Prediksi CNN</div>
                    <span class="bdg <?php echo e(Klasifikasi::kelasBadge($badgeSampah)); ?> bdg--lg" data-bind="level-sampah"><?php echo e($badgeSampah ?? '–'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const KEY_GRAFIK = 'raidas_pratinjau_grafik_1m_v4';
            const MAKS_TITIK = 6;
            const INTERVAL_DETIK = 60;
            const ZONA_WAKTU = window.RAIDAS?.timezone || 'Asia/Makassar';

            const canvas = document.getElementById('canvasPratinjauGabungan');
            const btnReset = document.getElementById('btnResetGrafikPratinjau');
            const legAir = document.getElementById('teksLegendaAir');
            const legAdc = document.getElementById('teksLegendaAdc');

            const bucketMenit = (detik) => Math.floor(Number(detik) / INTERVAL_DETIK);
            const ukuranTitik = (jumlah) => (jumlah > 4 ? 2 : 3);

            const fmtJam = (detik) => new Intl.DateTimeFormat('id-ID', {
                timeZone: ZONA_WAKTU,
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
            }).format(new Date(Number(detik) * 1000));

            const fmtAngka = (val) => new Intl.NumberFormat('id-ID', {
                maximumFractionDigits: 2,
            }).format(val);

            const ambilAngka = (val, izinkanNegatif = false) => {
                if (val === null || val === undefined || val === '') return null;
                const num = Number(val);
                if (!Number.isFinite(num)) return null;
                if (!izinkanNegatif && num < 0) return null;
                return num;
            };

            const normalisasiWaktu = (t) => {
                const num = Number(t);
                if (!Number.isFinite(num)) return null;
                return num > 1e11 ? Math.floor(num / 1000) : num;
            };

            const parseDom = (sel, izinkanNegatif = false) => {
                const txt = document.querySelector(sel)?.textContent?.trim();
                if (!txt || txt === '–') return null;
                const norm = txt.includes(',') && txt.includes('.')
                    ? txt.replace(/\./g, '').replace(',', '.')
                    : txt.includes(',')
                        ? txt.replace(',', '.')
                        : txt;
                const num = Number(norm);
                if (!Number.isFinite(num)) return null;
                if (!izinkanNegatif && num < 0) return null;
                return num;
            };

            const muatLokal = (nowSec) => {
                try {
                    const raw = localStorage.getItem(KEY_GRAFIK);
                    const arr = raw ? JSON.parse(raw) : [];
                    if (!Array.isArray(arr)) return [];
                    const batasBawah = bucketMenit(nowSec) - (MAKS_TITIK * 2);
                    return arr
                        .map((p) => {
                            const sec = normalisasiWaktu(p?.t);
                            if (!Number.isFinite(sec)) return null;
                            const m = bucketMenit(sec);
                            return {
                                m,
                                t: m * INTERVAL_DETIK,
                                air: ambilAngka(p?.air, true),
                                adc: ambilAngka(p?.adc, false),
                            };
                        })
                        .filter((p) => p && p.m >= batasBawah && p.m <= bucketMenit(nowSec) + 2)
                        .sort((a, b) => a.t - b.t)
                        .reduce((acc, item) => {
                            const last = acc[acc.length - 1];
                            if (last && last.t === item.t) {
                                acc[acc.length - 1] = {
                                    t: last.t,
                                    air: item.air ?? last.air,
                                    adc: item.adc ?? last.adc,
                                };
                            } else {
                                acc.push({ t: item.t, air: item.air, adc: item.adc });
                            }
                            return acc;
                        }, [])
                        .slice(-MAKS_TITIK);
                } catch (_) {
                    return [];
                }
            };

            const simpanLokal = (arr) => {
                try {
                    localStorage.setItem(KEY_GRAFIK, JSON.stringify(arr.slice(-MAKS_TITIK)));
                } catch (_) {}
            };

            try {
                localStorage.removeItem('raidas_pratinjau_grafik_v2');
                localStorage.removeItem('raidas_pratinjau_grafik_1m_v1');
                localStorage.removeItem('raidas_pratinjau_grafik_1m_v2');
                localStorage.removeItem('raidas_pratinjau_grafik_1m_v3');
                localStorage.removeItem('raidas_grafik_deret_v1');
            } catch (_) {}

            const nowSec = Math.floor(Date.now() / 1000);
            const baseMenit = bucketMenit(nowSec) * INTERVAL_DETIK;
            const airAwal = parseDom('[data-bind="air"]', true);
            const adcAwal = parseDom('[data-bind="keruh"]', false);

            let points = muatLokal(nowSec);
            if (!points.length) {
                points = [
                    { t: baseMenit, air: airAwal, adc: adcAwal },
                ];
            }
            simpanLokal(points);

            const updateLegenda = () => {
                const airVals = points.map((p) => p.air).filter((v) => v !== null && Number.isFinite(v));
                const adcVals = points.map((p) => p.adc).filter((v) => v !== null && Number.isFinite(v));
                if (legAir) {
                    legAir.textContent = airVals.length
                        ? `Air: ${fmtAngka(Math.min(...airVals))} – ${fmtAngka(Math.max(...airVals))} cm`
                        : 'Air: 0 cm';
                }
                if (legAdc) {
                    legAdc.textContent = adcVals.length
                        ? `ADC: ${fmtAngka(Math.min(...adcVals))} – ${fmtAngka(Math.max(...adcVals))}`
                        : 'ADC: 0';
                }
            };

            let chart = null;
            if (canvas && typeof Chart !== 'undefined') {
                const ctx = canvas.getContext('2d');
                const gradAir = ctx.createLinearGradient(0, 0, 0, 230);
                gradAir.addColorStop(0, 'rgba(2, 132, 199, 0.24)');
                gradAir.addColorStop(1, 'rgba(2, 132, 199, 0.01)');

                const gradAdc = ctx.createLinearGradient(0, 0, 0, 230);
                gradAdc.addColorStop(0, 'rgba(217, 119, 6, 0.20)');
                gradAdc.addColorStop(1, 'rgba(217, 119, 6, 0.01)');

                const radiusAwal = ukuranTitik(points.length);

                chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: points.map((p) => fmtJam(p.t)),
                        datasets: [
                            {
                                label: 'Ketinggian Air (cm)',
                                yAxisID: 'yAir',
                                data: points.map((p) => p.air),
                                borderColor: '#0284c7',
                                backgroundColor: gradAir,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: radiusAwal,
                                pointHoverRadius: 5,
                            },
                            {
                                label: 'Nilai ADC',
                                yAxisID: 'yAdc',
                                data: points.map((p) => p.adc),
                                borderColor: '#d97706',
                                backgroundColor: gradAdc,
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                spanGaps: true,
                                pointRadius: radiusAwal,
                                pointHoverRadius: 5,
                            },
                        ],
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
                                    label: (item) => {
                                        if (item.parsed.y === null || item.parsed.y === undefined) {
                                            return `${item.dataset.label}: –`;
                                        }
                                        return item.dataset.yAxisID === 'yAir'
                                            ? `Air: ${fmtAngka(item.parsed.y)} cm`
                                            : `ADC: ${fmtAngka(item.parsed.y)}`;
                                    },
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
                                    color: '#64748b',
                                },
                            },
                            yAir: {
                                type: 'linear',
                                position: 'left',
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, 0.16)' },
                                ticks: {
                                    color: '#0284c7',
                                    callback: (v) => `${fmtAngka(v)} cm`,
                                },
                            },
                            yAdc: {
                                type: 'linear',
                                position: 'right',
                                beginAtZero: true,
                                grid: { drawOnChartArea: false },
                                ticks: {
                                    color: '#d97706',
                                    callback: (v) => `${fmtAngka(v)}`,
                                },
                            },
                        },
                    },
                });
            }

            updateLegenda();

            const sinkronChart = () => {
                simpanLokal(points);
                updateLegenda();
                if (chart) {
                    const radius = ukuranTitik(points.length);
                    chart.data.labels = points.map((p) => fmtJam(p.t));
                    chart.data.datasets[0].data = points.map((p) => p.air);
                    chart.data.datasets[0].pointRadius = radius;
                    chart.data.datasets[1].data = points.map((p) => p.adc);
                    chart.data.datasets[1].pointRadius = radius;
                    chart.update();
                }
            };

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r) return;
                const sec = normalisasiWaktu(r.t ?? r.at) ?? Math.floor(Date.now() / 1000);
                const menitBaru = bucketMenit(sec);
                const tsMenit = menitBaru * INTERVAL_DETIK;

                const airVal = ambilAngka(r.air ?? r.water, true) ?? parseDom('[data-bind="air"]', true);
                const adcVal = ambilAngka(r.adc ?? r.keruh ?? r.turb, false) ?? parseDom('[data-bind="keruh"]', false);

                const last = points[points.length - 1];
                let berubah = false;

                if (!last) {
                    points.push({ t: tsMenit, air: airVal, adc: adcVal });
                    if (points.length > MAKS_TITIK) points.shift();
                    berubah = true;
                } else if (menitBaru === bucketMenit(last.t)) {
                    last.air = airVal ?? last.air;
                    last.adc = adcVal ?? last.adc;
                    berubah = true;
                } else if (menitBaru > bucketMenit(last.t)) {
                    points.push({ t: tsMenit, air: airVal, adc: adcVal });
                    if (points.length > MAKS_TITIK) points.shift();
                    berubah = true;
                }

                if (berubah) {
                    sinkronChart();
                }
            });

            if (btnReset) {
                btnReset.addEventListener('click', () => {
                    try {
                        localStorage.removeItem(KEY_GRAFIK);
                        localStorage.removeItem('raidas_pratinjau_grafik_v2');
                        localStorage.removeItem('raidas_pratinjau_grafik_1m_v1');
                        localStorage.removeItem('raidas_pratinjau_grafik_1m_v2');
                        localStorage.removeItem('raidas_pratinjau_grafik_1m_v3');
                        localStorage.removeItem('raidas_grafik_deret_v1');
                    } catch (_) {}

                    const skrg = Math.floor(Date.now() / 1000);
                    const menitReset = bucketMenit(skrg) * INTERVAL_DETIK;
                    const airKini = parseDom('[data-bind="air"]', true);
                    const adcKini = parseDom('[data-bind="keruh"]', false);

                    points = [
                        { t: menitReset, air: airKini, adc: adcKini },
                    ];
                    sinkronChart();
                });
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'beranda',
    'judul' => 'Pratinjau Visual',
    'ket' => 'Kondisi saluran drainase ' . (config('raidas.lokasi') ?? '')
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/beranda/pratinjau.blade.php ENDPATH**/ ?>