
import { bus } from './langsung.js';
import { $, $$ } from './umum.js';

const JENDELA = 24 * 3600;
const angka = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
});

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
            ((p.t - mulai) / JENDELA) * 400,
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
    ).join(' ')}/>`;
}

function gambar(kotak, data) {
    const sekarang = Math.floor(Date.now() / 1000);

    const dalam = data.filter(
        (p) => p.t >= sekarang - JENDELA && p.t <= sekarang
    );

    const area = $('[data-grafik-area]', kotak);

    const a = titik(
        dalam.map((p) => ({ t: p.t, v: p.air })),
        sekarang
    );

    const b = titik(
        dalam.map((p) => ({ t: p.t, v: p.adc })),
        sekarang
    );

    const kosong = !a && !b;

    $('[data-grafik-kosong]', kotak).hidden = !kosong;
    $('[data-grafik-sumbu]', kotak).hidden = kosong;
    $('.lg1', kotak).hidden = kosong;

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
        `${dalam.length} pembacaan dalam 24 jam.`,
    ].join(', ');

    area.innerHTML = `
        <svg viewBox="0 0 400 140" role="img" aria-label="${ringkas}">
            <path d="M0 130H400M0 75H400M0 20H400"
                stroke="var(--bd)" stroke-width="1"/>
            ${a ? garis(a.xy, 'var(--line-a)') : ''}
            ${b ? garis(b.xy, 'var(--line-b)') : ''}
        </svg>
    `;

    $('[data-legenda="air"]', kotak).textContent = a
        ? `Ketinggian: ${angka.format(a.min)} sampai ${angka.format(a.maks)} cm`
        : 'Ketinggian: belum tersedia';

    $('[data-legenda="keruh"]', kotak).textContent = b
        ? `ADC: ${angka.format(b.min)} sampai ${angka.format(b.maks)}`
        : 'ADC: belum tersedia';

    $('[data-sumbu="awal"]', kotak).textContent = '24 jam lalu';
}

export function pasangGrafik() {
    $$('[data-grafik]').forEach((kotak) => {
        const data = JSON.parse(
            $('[data-grafik-data]', kotak).textContent
        );

        gambar(kotak, data);

        bus.addEventListener('reading', (e) => {
            const r = e.detail;

            if (!Number.isFinite(r.at)) return;

            if (!data.some((p) => p.t === r.at)) {
                data.push({
                    t: r.at,
                    air: r.water ?? null,
                    adc: r.adc ?? null,
                });

                gambar(kotak, data);
            }
        });
    });
}
