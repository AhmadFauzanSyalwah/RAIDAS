@extends('layouts.app', [
    'bagian' => 'riwayat',
    'judul' => 'Riwayat Grafik',
    'ket' => 'Rekaman grafik sensor per 1 menit (WITA) yang tersimpan dan mengulang otomatis setiap lewat jam 12 malam WITA'
])

@section('content')
@php
    $witaNow = \Illuminate\Support\Carbon::now('Asia/Makassar');
    $tanggalHariIniWita = $hariIni ?? $witaNow->format('Y-m-d');
    $labelHariIniWita = $witaNow->locale('id')->translatedFormat('l, d M Y');
@endphp

<style>
    .riwayat-wrap .c {
        padding: 24px 26px !important;
        border-radius: 16px !important;
    }
    .riwayat-wrap .sw a,
    .riwayat-wrap .btn,
    .riwayat-wrap a.btn {
        font-weight: 600 !important;
        border-radius: 10px !important;
    }
    .riwayat-wrap .sw a[aria-current="true"],
    .riwayat-wrap .sw a:hover {
        background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
        color: #ffffff !important;
        border-color: rgba(59, 130, 246, 0.85) !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24) !important;
    }
    .riwayat-filter-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .riwayat-grafik-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 18px;
        margin-top: 18px;
    }
    .riwayat-chart-box {
        position: relative;
        height: 255px;
        min-height: 255px;
        width: 100%;
    }
    .riwayat-chart-box canvas {
        display: block;
        width: 100% !important;
        height: 100% !important;
    }
    .riwayat-grafik-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid var(--bd);
        font-size: 13.5px;
    }
</style>

<div class="riwayat-wrap">
    {{-- KARTU HEADER & KONTROL HARIAN (WITA) --}}
    <div class="c" id="filter-riwayat-grafik">
        <div class="head">
            <div>
                <h3>Riwayat grafik hari ini</h3>
                <p class="s">
                    Tanggal: <strong id="labelTanggalAktif">{{ $labelHariIniWita }}</strong> · Zona waktu: <strong>WITA (UTC+8)</strong> · Mengulang otomatis tiap lewat jam 12 malam WITA
                </p>
            </div>

            <div class="riwayat-filter-wrap" role="group" aria-label="Kontrol riwayat grafik hari ini">
                <button type="button" class="btn d" id="btnResetGrafikHarian">
                    Reset Grafik Hari Ini
                </button>
            </div>
        </div>
    </div>

    {{-- DUA KARTU GRAFIK (KETINGGIAN AIR & TINGKAT KEKERUHAN) --}}
    <div class="riwayat-grafik-grid">
        {{-- GRAFIK 1: TREN KETINGGIAN AIR --}}
        <div class="c">
            <div class="head" style="margin-bottom:12px;">
                <div>
                    <h3>Tren ketinggian air</h3>
                    <p class="s">Titik per 1 menit · Satuan sentimeter (cm)</p>
                </div>

                <span class="s" id="badgeJumlahTitikAir" style="font-weight:600;">
                    0 titik
                </span>
            </div>

            <div id="areaGrafikAir" class="riwayat-chart-box">
                <canvas id="canvasRiwayatAir" aria-label="Grafik tren ketinggian air harian"></canvas>
            </div>

            <div class="riwayat-grafik-footer">
                <span class="s" id="ringkasanAir">Memuat data ketinggian air...</span>
                <span class="s" id="rentangWaktuAir" style="font-weight:600;"></span>
            </div>
        </div>

        {{-- GRAFIK 2: TREN TINGKAT KEKERUHAN --}}
        <div class="c">
            <div class="head" style="margin-bottom:12px;">
                <div>
                    <h3>Tren tingkat kekeruhan</h3>
                    <p class="s">Titik per 1 menit · Nilai sensor (ADC / NTU)</p>
                </div>

                <span class="s" id="badgeJumlahTitikKeruh" style="font-weight:600;">
                    0 titik
                </span>
            </div>

            <div id="areaGrafikKeruh" class="riwayat-chart-box">
                <canvas id="canvasRiwayatKeruh" aria-label="Grafik tren tingkat kekeruhan harian"></canvas>
            </div>

            <div class="riwayat-grafik-footer">
                <span class="s" id="ringkasanKeruh">Memuat data kekeruhan...</span>
                <span class="s" id="rentangWaktuKeruh" style="font-weight:600;"></span>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="dataServerGrafikHarian">@json($deretHarian ?? [])</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" onerror="var s=document.createElement('script');s.src='https://unpkg.com/chart.js@4.4.3/dist/chart.umd.min.js';document.head.appendChild(s);"></script>

<script>
(() => {
    const WITA_OFFSET_DETIK = 8 * 3600; // UTC+8 (WITA)
    const INTERVAL_DETIK = 60;
    const MAKS_TITIK_HARIAN = 1440;
    const STORAGE_PREFIX = 'raidas_riwayat_harian_wita_v3_';

    function getTanggalWitaDariDetik(timestampDetik) {
        const witaDate = new Date((Number(timestampDetik) + WITA_OFFSET_DETIK) * 1000);
        const y = witaDate.getUTCFullYear();
        const m = String(witaDate.getUTCMonth() + 1).padStart(2, '0');
        const d = String(witaDate.getUTCDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function getJamWitaDariDetik(timestampDetik) {
        const witaDate = new Date((Number(timestampDetik) + WITA_OFFSET_DETIK) * 1000);
        const hh = String(witaDate.getUTCHours()).padStart(2, '0');
        const mm = String(witaDate.getUTCMinutes()).padStart(2, '0');
        return `${hh}.${mm}`;
    }

    function getTanggalWitaSekarang() {
        return getTanggalWitaDariDetik(Math.floor(Date.now() / 1000));
    }

    function formatLabelTanggalWita(tanggalStr) {
        const parts = String(tanggalStr || '').split('-').map(Number);
        if (parts.length !== 3 || parts.some((n) => !Number.isFinite(n))) return tanggalStr;
        const utcDate = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
        return new Intl.DateTimeFormat('id-ID', {
            timeZone: 'UTC',
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        }).format(utcDate);
    }

    let hariAktifWita = getTanggalWitaSekarang();
    let storageKeyAktif = STORAGE_PREFIX + hariAktifWita;

    const fmtAngka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

    function bucketMenit(detik) {
        return Math.floor(Number(detik) / INTERVAL_DETIK);
    }

    function normalisasiWaktu(t) {
        const num = Number(t);
        if (!Number.isFinite(num) || num <= 0) return null;
        return num > 1e11 ? Math.floor(num / 1000) : Math.floor(num);
    }

    function normalisasiAngka(v) {
        if (v === null || v === undefined || v === '') return null;
        const num = Number(v);
        return Number.isFinite(num) ? num : null;
    }

    function normalisasiItem(item, tanggalTarget = hariAktifWita) {
        if (!item || typeof item !== 'object') return null;
        const t = normalisasiWaktu(item.t ?? item.at ?? item.timestamp);
        if (!t) return null;
        if (getTanggalWitaDariDetik(t) !== tanggalTarget) return null;

        return {
            t: bucketMenit(t) * INTERVAL_DETIK,
            air: normalisasiAngka(item.air ?? item.water ?? item.ketinggian_air),
            adc: normalisasiAngka(item.adc ?? item.turb ?? item.keruh ?? item.tingkat_kekeruhan),
        };
    }

    function bersihkanKeyHariLalu(tanggalSekarang) {
        try {
            const keysToRemove = [];
            for (let i = 0; i < localStorage.length; i++) {
                const k = localStorage.key(i);
                if (!k) continue;
                if (k.startsWith(STORAGE_PREFIX) && k !== STORAGE_PREFIX + tanggalSekarang) {
                    keysToRemove.push(k);
                }
                if (k.startsWith('raidas_riwayat_harian_v2_') && !k.endsWith(tanggalSekarang)) {
                    keysToRemove.push(k);
                }
            }
            keysToRemove.forEach((k) => localStorage.removeItem(k));
        } catch (_) {}
    }

    function bacaLokal(tanggalTarget) {
        try {
            const raw = localStorage.getItem(STORAGE_PREFIX + tanggalTarget);
            const parsed = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(parsed)) return [];
            return parsed.map((it) => normalisasiItem(it, tanggalTarget)).filter(Boolean);
        } catch (_) {
            return [];
        }
    }

    function simpanLokal(tanggalTarget, daftar) {
        try {
            localStorage.setItem(
                STORAGE_PREFIX + tanggalTarget,
                JSON.stringify(daftar.slice(-MAKS_TITIK_HARIAN))
            );
        } catch (_) {}
    }

    function gabungDanUrutkan(sumberA, sumberB, tanggalTarget) {
        const petaMenit = new Map();

        for (const raw of [...sumberA, ...sumberB]) {
            const item = normalisasiItem(raw, tanggalTarget);
            if (!item) continue;

            const key = bucketMenit(item.t);
            const lama = petaMenit.get(key);
            if (lama) {
                petaMenit.set(key, {
                    t: lama.t,
                    air: item.air ?? lama.air,
                    adc: item.adc ?? lama.adc,
                });
            } else {
                petaMenit.set(key, item);
            }
        }

        return Array.from(petaMenit.values())
            .sort((a, b) => a.t - b.t)
            .slice(-MAKS_TITIK_HARIAN);
    }

    let dataServerHariIni = [];
    try {
        const elServer = document.getElementById('dataServerGrafikHarian');
        const rawServer = elServer ? JSON.parse(elServer.textContent || '[]') : [];
        if (Array.isArray(rawServer)) {
            dataServerHariIni = rawServer
                .map((it) => normalisasiItem(it, hariAktifWita))
                .filter(Boolean);
        }
    } catch (_) {
        dataServerHariIni = [];
    }

    bersihkanKeyHariLalu(hariAktifWita);
    let riwayatHariIni = gabungDanUrutkan(dataServerHariIni, bacaLokal(hariAktifWita), hariAktifWita);
    simpanLokal(hariAktifWita, riwayatHariIni);

    let chartAir = null;
    let chartKeruh = null;

    function buatOpsiChart(warnaTeks, warnaGrid, satuan) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 450,
                easing: 'easeOutQuart',
            },
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: (items) => {
                            const lbl = items?.[0]?.label ?? '';
                            return lbl ? `${lbl} WITA` : '';
                        },
                        label: (ctx) => {
                            const val = ctx.parsed?.y;
                            if (val === null || val === undefined || !Number.isFinite(Number(val))) {
                                return `Tidak ada data ${satuan}`;
                            }
                            return `${fmtAngka.format(val)} ${satuan}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: warnaTeks,
                        maxTicksLimit: 5,
                        maxRotation: 0,
                        font: {
                            family: 'Inter, system-ui, sans-serif',
                            size: 11,
                            weight: '400',
                        },
                    },
                },
                y: {
                    grid: { color: warnaGrid },
                    ticks: {
                        color: warnaTeks,
                        maxTicksLimit: 4,
                        font: {
                            family: 'Inter, system-ui, sans-serif',
                            size: 11,
                            weight: '400',
                        },
                        callback: (value) => fmtAngka.format(value),
                    },
                },
            },
        };
    }

    function sinkronkanChartTunggal(canvasId, chartRef, fieldKey, warnaGaris, warnaArea, satuan) {
        const container = document.getElementById(canvasId)?.parentElement;
        if (!container) return chartRef;

        const valid = riwayatHariIni.filter((d) => Number.isFinite(d[fieldKey]));
        let pesanKosong = container.querySelector('.riwayat-empty-msg');

        if (!valid.length) {
            if (chartRef) {
                chartRef.destroy();
                chartRef = null;
            }
            const canvas = document.getElementById(canvasId);
            if (canvas) canvas.style.display = 'none';
            if (!pesanKosong) {
                pesanKosong = document.createElement('p');
                pesanKosong.className = 'empty riwayat-empty-msg';
                pesanKosong.style.cssText = 'padding:36px 16px;text-align:center;margin:0;';
                container.appendChild(pesanKosong);
            }
            pesanKosong.innerHTML = `
                <b>Belum ada data ${satuan} untuk hari ini (${hariAktifWita} WITA).</b>
                Grafik akan terisi otomatis per 1 menit dan mengulang saat lewat jam 12 malam WITA.
            `;
            pesanKosong.style.display = '';
            return null;
        }

        if (pesanKosong) pesanKosong.style.display = 'none';
        const canvas = document.getElementById(canvasId);
        if (!canvas) return chartRef;
        canvas.style.display = 'block';

        if (typeof Chart === 'undefined') return chartRef;

        const isLight = document.documentElement.dataset.theme === 'light';
        const warnaTeks = isLight ? '#475569' : '#cbd5e1';
        const warnaGrid = isLight ? 'rgba(15, 23, 42, 0.12)' : 'rgba(148, 163, 184, 0.16)';

        const labels = valid.map((d) => getJamWitaDariDetik(d.t));
        const values = valid.map((d) => d[fieldKey]);
        const radius = valid.length > 25 ? 2.5 : 4;

        if (!chartRef) {
            const ctx = canvas.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 240);
            grad.addColorStop(0, warnaArea.replace('RGB', '0.32'));
            grad.addColorStop(1, warnaArea.replace('RGB', '0.01'));

            return new Chart(ctx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: satuan,
                        data: values,
                        borderColor: warnaGaris,
                        backgroundColor: grad,
                        borderWidth: 2.4,
                        tension: 0.35,
                        fill: true,
                        spanGaps: true,
                        pointRadius: radius,
                        pointHoverRadius: 5,
                        pointBackgroundColor: warnaGaris,
                        pointBorderColor: isLight ? '#ffffff' : '#0f172a',
                        pointBorderWidth: 1.2,
                    }],
                },
                options: buatOpsiChart(warnaTeks, warnaGrid, satuan),
            });
        }

        chartRef.data.labels = labels;
        chartRef.data.datasets[0].data = values;
        chartRef.data.datasets[0].pointRadius = radius;
        chartRef.data.datasets[0].pointBorderColor = isLight ? '#ffffff' : '#0f172a';
        chartRef.options = buatOpsiChart(warnaTeks, warnaGrid, satuan);
        chartRef.update();
        return chartRef;
    }

    function perbaruiLabelHariIni() {
        const elLabel = document.getElementById('labelTanggalAktif');
        if (elLabel) {
            elLabel.textContent = formatLabelTanggalWita(hariAktifWita);
        }
    }

    function perbaruiSemuaTampilan() {
        perbaruiLabelHariIni();
        chartAir = sinkronkanChartTunggal(
            'canvasRiwayatAir',
            chartAir,
            'air',
            '#38bdf8',
            'rgba(56, 189, 248, RGB)',
            'cm'
        );
        chartKeruh = sinkronkanChartTunggal(
            'canvasRiwayatKeruh',
            chartKeruh,
            'adc',
            '#f59e0b',
            'rgba(245, 158, 11, RGB)',
            'ADC'
        );

        const validAir = riwayatHariIni.filter((d) => Number.isFinite(d.air));
        const validKeruh = riwayatHariIni.filter((d) => Number.isFinite(d.adc));

        const badgeAir = document.getElementById('badgeJumlahTitikAir');
        const badgeKeruh = document.getElementById('badgeJumlahTitikKeruh');
        if (badgeAir) badgeAir.textContent = `${validAir.length} titik`;
        if (badgeKeruh) badgeKeruh.textContent = `${validKeruh.length} titik`;

        const ringkasAir = document.getElementById('ringkasanAir');
        if (ringkasAir) {
            if (validAir.length) {
                const terakhir = validAir[validAir.length - 1].air;
                const min = Math.min(...validAir.map((d) => d.air));
                const max = Math.max(...validAir.map((d) => d.air));
                ringkasAir.innerHTML = `Terakhir: <b>${fmtAngka.format(terakhir)} cm</b> (Min: ${fmtAngka.format(min)}, Maks: ${fmtAngka.format(max)})`;
            } else {
                ringkasAir.textContent = 'Belum ada data ketinggian air hari ini';
            }
        }

        const ringkasKeruh = document.getElementById('ringkasanKeruh');
        if (ringkasKeruh) {
            if (validKeruh.length) {
                const terakhir = validKeruh[validKeruh.length - 1].adc;
                const min = Math.min(...validKeruh.map((d) => d.adc));
                const max = Math.max(...validKeruh.map((d) => d.adc));
                ringkasKeruh.innerHTML = `Terakhir: <b>${fmtAngka.format(terakhir)} ADC</b> (Min: ${fmtAngka.format(min)}, Maks: ${fmtAngka.format(max)})`;
            } else {
                ringkasKeruh.textContent = 'Belum ada data kekeruhan hari ini';
            }
        }

        const elRentangAir = document.getElementById('rentangWaktuAir');
        const elRentangKeruh = document.getElementById('rentangWaktuKeruh');
        if (riwayatHariIni.length) {
            const awal = getJamWitaDariDetik(riwayatHariIni[0].t);
            const akhir = getJamWitaDariDetik(riwayatHariIni[riwayatHariIni.length - 1].t);
            const teksRentang = `${awal} – ${akhir} WITA`;
            if (elRentangAir) elRentangAir.textContent = teksRentang;
            if (elRentangKeruh) elRentangKeruh.textContent = teksRentang;
        } else {
            if (elRentangAir) elRentangAir.textContent = '';
            if (elRentangKeruh) elRentangKeruh.textContent = '';
        }
    }

    function cekDanMulaiSiklusHariBaruWita() {
        const tanggalSekarangWita = getTanggalWitaSekarang();
        if (tanggalSekarangWita === hariAktifWita) return false;

        hariAktifWita = tanggalSekarangWita;
        storageKeyAktif = STORAGE_PREFIX + hariAktifWita;
        dataServerHariIni = [];
        riwayatHariIni = [];
        bersihkanKeyHariLalu(hariAktifWita);
        simpanLokal(hariAktifWita, riwayatHariIni);
        perbaruiSemuaTampilan();
        return true;
    }

    const cobaRenderAwal = () => {
        perbaruiSemuaTampilan();
        if (typeof Chart === 'undefined') {
            setTimeout(cobaRenderAwal, 150);
        }
    };
    cobaRenderAwal();

    setInterval(() => {
        cekDanMulaiSiklusHariBaruWita();
    }, 5000);

    const observerTema = new MutationObserver(() => perbaruiSemuaTampilan());
    observerTema.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme'],
    });

    window.addEventListener('raidas:reading', (e) => {
        const r = e.detail;
        if (!r) return;

        const waktuDetik = normalisasiWaktu(r.t ?? r.at ?? r.timestamp ?? Math.floor(Date.now() / 1000));
        if (!waktuDetik) return;

        const tanggalBacaanWita = getTanggalWitaDariDetik(waktuDetik);
        const tanggalSekarangWita = getTanggalWitaSekarang();

        if (tanggalSekarangWita !== hariAktifWita || tanggalBacaanWita > hariAktifWita) {
            const targetHari = tanggalBacaanWita > tanggalSekarangWita ? tanggalBacaanWita : tanggalSekarangWita;
            hariAktifWita = targetHari;
            storageKeyAktif = STORAGE_PREFIX + hariAktifWita;
            dataServerHariIni = [];
            riwayatHariIni = [];
            bersihkanKeyHariLalu(hariAktifWita);
        }

        const titikBaru = normalisasiItem({
            t: waktuDetik,
            air: r.air ?? r.water ?? r.ketinggian_air,
            adc: r.adc ?? r.turb ?? r.keruh ?? r.tingkat_kekeruhan,
        }, hariAktifWita);

        if (!titikBaru) return;

        riwayatHariIni = gabungDanUrutkan(riwayatHariIni, [titikBaru], hariAktifWita);
        simpanLokal(hariAktifWita, riwayatHariIni);
        perbaruiSemuaTampilan();
    });

    const btnReset = document.getElementById('btnResetGrafikHarian');
    if (btnReset) {
        btnReset.addEventListener('click', () => {
            cekDanMulaiSiklusHariBaruWita();
            try {
                localStorage.removeItem(storageKeyAktif);
            } catch (_) {}
            riwayatHariIni = gabungDanUrutkan(dataServerHariIni, [], hariAktifWita);
            simpanLokal(hariAktifWita, riwayatHariIni);
            perbaruiSemuaTampilan();
        });
    }
})();
</script>
@endsection