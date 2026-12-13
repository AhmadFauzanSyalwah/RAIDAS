<?php use \App\Support\Klasifikasi; ?>

<?php
    $deretAman = is_array($deret ?? null) ? $deret : [];
    $rawAir = $terbaru['air'] ?? null;
    $angkaAirAwal = ($rawAir !== null && $rawAir !== '' && is_numeric($rawAir))
        ? Klasifikasi::angka($rawAir)
        : '0';
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <style>
        .ketinggian-chart-box {
            position: relative;
            height: 270px;
            min-height: 270px;
            width: 100%;
            padding: 10px 8px 6px;
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(59, 130, 246, 0.07) 0%, rgba(15, 23, 42, 0.02) 100%);
        }
        .ketinggian-chart-box canvas {
            display: block;
            width: 100% !important;
            height: 100% !important;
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
            padding: 7px 13px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 500;
            border: 1px solid rgba(148, 163, 184, 0.28);
            background: rgba(148, 163, 184, 0.1);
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
            <a class="btn d" href="<?php echo e(route('air.kekeruhan')); ?>">Lihat Kekeruhan Air</a>
        </div>

        <div class="val">
            <span data-bind="air">
                <?php echo e($angkaAirAwal); ?>

            </span>
            <small> cm</small>
        </div>

        <div class="s">
            Sensor ultrasonik AJ-SR04M
        </div>

        <div class="s">
            Status sensor:
            <span data-bind="status-sensor-air">
                <?php echo e($terbaru['status_sensor_air'] ?? 'Belum tersedia'); ?>

            </span>
        </div>

        <div class="s">
            Status air:
            <span data-bind="status-air">
                <?php echo e($terbaru['status_air'] ?? 'Belum tersedia'); ?>

            </span>
        </div>

        <?php echo $__env->make('partials.badge', [
            'label' => $terbaru['level_air'] ?? null,
            'bind' => 'level-air'
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    
    <div class="c p" style="margin-top:16px">
        <div class="head">
            <div>
                <h3>Tren ketinggian air</h3>
                <p class="s">Titik per 1 menit · Angka di sumbu kiri (cm), status di bawah grafik</p>
            </div>
            <button type="button" class="btn d" id="btnResetGrafikAir">Reset Grafik</button>
        </div>

        <div id="grafik-air-wadah">
            <div class="ketinggian-chart-box">
                <canvas id="canvasGrafikAir" aria-label="Grafik tren ketinggian air"></canvas>
            </div>
            <div class="ketinggian-pills">
                <span class="ketinggian-pill">
                    <span class="ketinggian-dot"></span>
                    <span id="ringkas-air">Angka: <?php echo e($angkaAirAwal); ?> cm</span>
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
            const KUNCI_HISTORI = 'raidas_ketinggian_grafik_1m_v4';
            const MAKS_TITIK = 6;
            const INTERVAL_DETIK = 60;
            const ZONA_WAKTU = window.RAIDAS?.timezone || 'Asia/Makassar';

            const canvasAir = document.getElementById('canvasGrafikAir');
            const ringkasAir = document.getElementById('ringkas-air');
            const statusAirBawah = document.getElementById('status-air-bawah');
            const btnReset = document.getElementById('btnResetGrafikAir');

            const bucketMenit = (detik) => Math.floor(Number(detik) / INTERVAL_DETIK);
            const ukuranTitik = (jumlah) => (jumlah > 4 ? 2 : 3);

            const infoStatusAir = (cm) => {
                if (cm === null || cm === undefined || !Number.isFinite(Number(cm))) return null;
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
                if (!item || typeof item !== 'object') return null;
                const raw = item.air ?? item.water ?? item.tinggi_air ?? item.level_air ?? null;
                if (raw === null || raw === undefined || raw === '') return null;
                const num = Number(String(raw).replace(',', '.'));
                return Number.isFinite(num) ? num : null;
            };

            const parseAirDom = () => {
                const teksAir = document.querySelector('[data-bind="air"]')?.textContent?.replace(',', '.').trim();
                if (!teksAir || teksAir === '–') return null;
                const num = Number(teksAir);
                return Number.isFinite(num) ? num : null;
            };

            const bacaHistoriLokal = (nowSec) => {
                try {
                    const raw = localStorage.getItem(KUNCI_HISTORI);
                    const parsed = raw ? JSON.parse(raw) : [];
                    if (!Array.isArray(parsed)) return [];
                    const batasBawah = bucketMenit(nowSec) - (MAKS_TITIK * 2);
                    return parsed
                        .map((p) => {
                            const sec = normalisasiWaktu(p?.t ?? p?.at);
                            if (!Number.isFinite(sec)) return null;
                            const m = bucketMenit(sec);
                            return {
                                m,
                                t: m * INTERVAL_DETIK,
                                air: ambilAir(p),
                            };
                        })
                        .filter((p) => p && p.m >= batasBawah && p.m <= bucketMenit(nowSec) + 2)
                        .sort((a, b) => a.t - b.t)
                        .reduce((acc, item) => {
                            const terakhir = acc[acc.length - 1];
                            if (terakhir && terakhir.t === item.t) {
                                acc[acc.length - 1] = {
                                    t: terakhir.t,
                                    air: item.air ?? terakhir.air,
                                };
                            } else {
                                acc.push({ t: item.t, air: item.air });
                            }
                            return acc;
                        }, [])
                        .slice(-MAKS_TITIK);
                } catch (_) {
                    return [];
                }
            };

            const simpanHistoriLokal = (list) => {
                try {
                    localStorage.setItem(KUNCI_HISTORI, JSON.stringify(list.slice(-MAKS_TITIK)));
                } catch (_) {}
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

            const inisialisasiGrafik = () => {
                if (typeof Chart === 'undefined') return false;

                try {
                    localStorage.removeItem('raidas_beranda_grafik_v1');
                    localStorage.removeItem('raidas_ketinggian_grafik_1m_v1');
                    localStorage.removeItem('raidas_ketinggian_grafik_1m_v2');
                    localStorage.removeItem('raidas_ketinggian_grafik_1m_v3');
                } catch (_) {}

                const nowSec = Math.floor(Date.now() / 1000);
                const baseMenit = bucketMenit(nowSec) * INTERVAL_DETIK;
                const airAwal = parseAirDom();

                let points = bacaHistoriLokal(nowSec);
                if (!points.length) {
                    points = [
                        { t: baseMenit, air: airAwal },
                    ];
                }
                simpanHistoriLokal(points);

                let chartAir = null;

                const perbaruiRingkasan = (list) => {
                    const airVals = list
                        .map((p) => p.air)
                        .filter((v) => v !== null && v !== undefined && Number.isFinite(Number(v)))
                        .map(Number);

                    const airTerakhir = parseAirDom() ?? (airVals.length ? airVals[airVals.length - 1] : null);

                    if (ringkasAir) {
                        ringkasAir.textContent = airTerakhir !== null
                            ? `Angka: ${fmtAngka(airTerakhir)} cm`
                            : 'Angka: 0 cm';
                    }
                    if (statusAirBawah) {
                        const stAir = airTerakhir !== null ? infoStatusAir(airTerakhir) : null;
                        statusAirBawah.textContent = `Status: ${stAir || 'Menunggu data / belum nyala'}`;
                    }
                };

                const renderChart = () => {
                    perbaruiRingkasan(points);
                    if (!chartAir) return;
                    chartAir.data.labels = points.map((p) => fmtJam(p.t));
                    chartAir.data.datasets[0].data = points.map((p) =>
                        p.air !== null && p.air !== undefined && Number.isFinite(Number(p.air))
                            ? Number(p.air)
                            : null
                    );
                    chartAir.data.datasets[0].pointRadius = ukuranTitik(points.length);
                    chartAir.update();
                };

                if (canvasAir) {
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
                                data: points.map((p) =>
                                    p.air !== null && p.air !== undefined && Number.isFinite(Number(p.air))
                                        ? Number(p.air)
                                        : null
                                ),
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
                                        label: (ctx) => ctx.parsed.y !== null && ctx.parsed.y !== undefined
                                            ? `${fmtAngka(ctx.parsed.y)} cm`
                                            : 'Belum ada data / belum nyala',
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

                perbaruiRingkasan(points);

                if (btnReset) {
                    btnReset.addEventListener('click', () => {
                        try {
                            localStorage.removeItem(KUNCI_HISTORI);
                            localStorage.removeItem('raidas_beranda_grafik_v1');
                            localStorage.removeItem('raidas_ketinggian_grafik_1m_v1');
                            localStorage.removeItem('raidas_ketinggian_grafik_1m_v2');
                            localStorage.removeItem('raidas_ketinggian_grafik_1m_v3');
                        } catch (_) {}

                        const skrg = Math.floor(Date.now() / 1000);
                        const menitReset = bucketMenit(skrg) * INTERVAL_DETIK;
                        const airKini = parseAirDom();

                        points = [
                            { t: menitReset, air: airKini },
                        ];
                        simpanHistoriLokal(points);
                        renderChart();
                    });
                }

                window.addEventListener('raidas:reading', (e) => {
                    const r = e.detail;
                    if (!r) return;
                    const sec = normalisasiWaktu(r.t ?? r.at) ?? Math.floor(Date.now() / 1000);
                    const menitBaru = bucketMenit(sec);
                    const tsMenit = menitBaru * INTERVAL_DETIK;

                    const airDariDom = parseAirDom();
                    const nilaiAir = ambilAir(r) ?? airDariDom;

                    const terakhir = points[points.length - 1];
                    let berubah = false;

                    if (!terakhir) {
                        points.push({ t: tsMenit, air: nilaiAir });
                        if (points.length > MAKS_TITIK) points.shift();
                        berubah = true;
                    } else if (menitBaru === bucketMenit(terakhir.t)) {
                        terakhir.air = nilaiAir ?? terakhir.air;
                        berubah = true;
                    } else if (menitBaru > bucketMenit(terakhir.t)) {
                        points.push({ t: tsMenit, air: nilaiAir });
                        if (points.length > MAKS_TITIK) points.shift();
                        berubah = true;
                    }

                    if (berubah) {
                        simpanHistoriLokal(points);
                        renderChart();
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
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Ketinggian Air',
    'ket' => 'Pemantauan ketinggian air dan grafik 24 jam terakhir',
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/air/ketinggian.blade.php ENDPATH**/ ?>