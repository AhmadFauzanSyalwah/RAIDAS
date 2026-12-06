import { bus } from './langsung.js';
import { $, $$ } from './umum.js';

const JENDELA = 24 * 3600;
const INTERVAL_MENIT_DETIK = 60;
const angka = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
});

function bucketMenit(detik) {
    return Math.floor(Number(detik) / INTERVAL_MENIT_DETIK);
}

function normalisasiWaktu(t) {
    const num = Number(t);
    if (!Number.isFinite(num)) return null;
    return num > 1e11 ? Math.floor(num / 1000) : num;
}

function normalisasiTitik(item) {
    if (!item || typeof item !== 'object') return null;
    const t = normalisasiWaktu(item.t ?? item.at ?? item.timestamp);
    if (!Number.isFinite(t)) return null;

    const airRaw = item.air ?? item.water ?? null;
    const adcRaw = item.adc ?? item.turb ?? item.keruh ?? null;

    const air = airRaw !== null && airRaw !== '' && Number.isFinite(Number(airRaw))
        ? Number(airRaw)
        : null;
    const adc = adcRaw !== null && adcRaw !== '' && Number.isFinite(Number(adcRaw))
        ? Number(adcRaw)
        : null;

    return {
        t: bucketMenit(t) * INTERVAL_MENIT_DETIK,
        air,
        adc,
    };
}

function agregasiPerMenit(items) {
    const terurut = [...items].sort((a, b) => a.t - b.t);
    const hasil = [];

    for (const item of terurut) {
        const terakhir = hasil[hasil.length - 1];
        if (terakhir && bucketMenit(item.t) === bucketMenit(terakhir.t)) {
            hasil[hasil.length - 1] = {
                t: terakhir.t,
                air: item.air ?? terakhir.air,
                adc: item.adc ?? terakhir.adc,
            };
        } else {
            hasil.push({ ...item });
        }
    }

    return hasil;
}

function titik(nilai, akhir) {
    const valid = nilai.filter(
        (p) => Number.isFinite(p.v) && Number.isFinite(p.t)
    );

    if (!valid.length) return null;

    const min = Math.min(...valid.map((p) => p.v));
    const maks = Math.max(...valid.map((p) => p.v));
    const mulai = akhir - JENDELA;

    return {
        min,
        maks,
        xy: valid.map((p) => [
            Math.min(400, Math.max(0, ((p.t - mulai) / JENDELA) * 400)),
            130 - ((p.v - min) / (maks - min || 1)) * 110,
        ]),
    };
}

function garis(xy, warna) {
    if (!xy?.length) return '';

    if (xy.length === 1) {
        return `<circle cx="${xy[0][0].toFixed(1)}" cy="${xy[0][1].toFixed(1)}" r="4" fill="${warna}" stroke="none"/>`;
    }

    return `<polyline fill="none" stroke="${warna}" points="${xy.map(
        ([x, y]) => `${x.toFixed(1)},${y.toFixed(1)}`
    ).join(' ')}"/>`;
}

function gambar(kotak, data) {
    const sekarang = Math.floor(Date.now() / 1000);
    const area = $('[data-grafik-area]', kotak);
    if (!area) return;

    const terurut = agregasiPerMenit(data);
    let dalam = terurut.filter(
        (p) => p.t >= sekarang - JENDELA && p.t <= sekarang + 300
    );

    // Jika tidak ada data dalam 24 jam terakhir tapi ada riwayat tersimpan, tampilkan titik terakhir
    if (!dalam.length && terurut.length) {
        dalam = terurut.slice(-12);
    }

    const a = titik(
        dalam.map((p) => ({ t: p.t, v: p.air })),
        sekarang
    );

    const b = titik(
        dalam.map((p) => ({ t: p.t, v: p.adc })),
        sekarang
    );

    const kosong = !a && !b;

    const elKosong = $('[data-grafik-kosong]', kotak);
    const elSumbu = $('[data-grafik-sumbu]', kotak);
    const elLegenda = $('.lg1', kotak);

    if (elKosong) elKosong.hidden = !kosong;
    if (elSumbu) elSumbu.hidden = kosong;
    if (elLegenda) elLegenda.hidden = kosong;

    if (kosong) {
        area.replaceChildren();
        return;
    }

    const ringkas = [
        a
            ? `Ketinggian air ${angka.format(a.min)} sampai ${angka.format(a.maks)} cm`
            : 'Data ketinggian air belum tersedia',
        b
            ? `Nilai ADC ${angka.format(b.min)} sampai ${angka.format(b.maks)}`
            : 'Data ADC belum tersedia',
        `${dalam.length} pembacaan.`,
    ].join(', ');

    area.innerHTML = `
        <svg viewBox="0 0 400 140" role="img" aria-label="${ringkas}">
            <path d="M0 130H400M0 75H400M0 20H400"
                stroke="var(--bd)" stroke-width="1"/>
            ${a ? garis(a.xy, 'var(--line-a)') : ''}
            ${b ? garis(b.xy, 'var(--line-b)') : ''}
        </svg>
    `;

    const legAir = $('[data-legenda="air"]', kotak);
    const legKeruh = $('[data-legenda="keruh"]', kotak);
    const sumbuAwal = $('[data-sumbu="awal"]', kotak);

    if (legAir) {
        legAir.textContent = a
            ? `Ketinggian: ${angka.format(a.min)} sampai ${angka.format(a.maks)} cm`
            : 'Ketinggian: belum tersedia';
    }

    if (legKeruh) {
        legKeruh.textContent = b
            ? `ADC: ${angka.format(b.min)} sampai ${angka.format(b.maks)}`
            : 'ADC: belum tersedia';
    }

    if (sumbuAwal) {
        sumbuAwal.textContent = '24 jam lalu';
    }
}

export function pasangGrafik() {
    $$('[data-grafik]').forEach((kotak) => {
        const skripData = $('[data-grafik-data]', kotak);
        let mentah = [];

        try {
            mentah = skripData ? JSON.parse(skripData.textContent || '[]') : [];
        } catch (err) {
            console.error('Gagal mengurai data grafik:', err);
            mentah = [];
        }

        let data = agregasiPerMenit(
            (Array.isArray(mentah) ? mentah : [])
                .map(normalisasiTitik)
                .filter(Boolean)
        );

        gambar(kotak, data);

        bus.addEventListener('reading', (e) => {
            const r = e.detail;
            if (!r) return;

            const titikBaru = normalisasiTitik({
                t: r.at ?? r.t,
                air: r.water ?? r.air ?? null,
                adc: r.adc ?? r.turb ?? null,
            });

            if (!titikBaru) return;

            const terakhir = data[data.length - 1];
            if (!terakhir) {
                data.push(titikBaru);
                gambar(kotak, data);
                return;
            }

            if (bucketMenit(titikBaru.t) === bucketMenit(terakhir.t)) {
                terakhir.air = titikBaru.air ?? terakhir.air;
                terakhir.adc = titikBaru.adc ?? terakhir.adc;
                gambar(kotak, data);
                return;
            }

            if (bucketMenit(titikBaru.t) > bucketMenit(terakhir.t)) {
                data.push(titikBaru);
                gambar(kotak, data);
            }
        });
    });
}