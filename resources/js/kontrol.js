import { bus, state } from './langsung.js';
import { $, $$ } from './umum.js';

const cfg = window.RAIDAS;
const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function kirim(url, body = {}) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const pesan = { 401: 'Sesi habis. Masuk lagi.', 419: 'Sesi habis. Muat ulang halaman.' }[res.status];
        throw new Error(data.message || pesan || 'Permintaan gagal.');
    }
    return data;
}

function pasangAmbil() {
    const tombol = $$('[data-aksi="ambil"]');
    if (!tombol.length) return;

    const status = $$('[data-ambil-status]');
    const tulis = (t) => status.forEach((s) => (s.textContent = t));
    const kunci = (ya) => tombol.forEach((b) => (b.disabled = ya));
    let menunggu = null;
    let timer = null;

    if (!cfg.firebase) {
        kunci(true);
        tulis('Tidak tersedia: Firebase belum dikonfigurasi di server.');
        return;
    }

    tombol.forEach((b) =>
        b.addEventListener('click', async () => {
            kunci(true);
            tulis('Mengirim permintaan ke perangkat…');
            try {
                const d = await kirim(cfg.url.ambil);
                menunggu = Number(d.request_id);
                tulis('Permintaan terkirim. Menunggu perangkat mengambil data…');
                timer = setTimeout(() => {
                    menunggu = null;
                    kunci(false);
                    tulis('Perangkat belum menanggapi dalam 2 menit. Periksa daya dan Wi-Fi ESP32, lalu coba lagi.');
                }, cfg.tungguDetik * 1000);
            } catch (e) {
                kunci(false);
                tulis(e.message);
            }
        }),
    );

    bus.addEventListener('reading', (e) => {
        if (menunggu !== null && Number(e.detail.requestId) === menunggu) {
            clearTimeout(timer);
            menunggu = null;
            kunci(false);
            tulis('Data baru diterima.');
        }
    });
}

function pasangLed() {
    const mode = $$('[data-led-mode]');
    if (!mode.length) return;

    const toggle = $('[data-led-toggle]');
    const status = $('[data-led-status]');
    const keterangan = { otomatis: 'Mode otomatis: LED menyala sendiri saat kondisi gelap.', manual: 'Mode manual: LED dinyalakan dan dimatikan dari sini.' };

    const nyala = () => Boolean(state.status?.led_on ?? state.control?.led_on);
    const tampil = () => {
        if (!state.control) return;
        const aktif = state.control.led_mode === 'manual' ? 'manual' : 'otomatis';
        mode.forEach((b) => {
            b.setAttribute('aria-pressed', String(b.dataset.ledMode === aktif));
            b.disabled = false;
        });
        $('[data-bind="led-mode-teks"]').textContent = keterangan[aktif];
        toggle.disabled = aktif !== 'manual';
        toggle.textContent = nyala() ? 'Matikan LED' : 'Nyalakan LED';
    };

    if (!cfg.firebase) {
        $('[data-bind="led-mode-teks"]').textContent = 'Tidak tersedia: Firebase belum dikonfigurasi di server.';
        return;
    }

    const jalankan = async (body) => {
        status.textContent = 'Mengirim perintah…';
        try {
            await kirim(cfg.url.led, body);
            status.textContent = 'Perintah terkirim ke perangkat.';
        } catch (e) {
            status.textContent = e.message;
        }
    };
    mode.forEach((b) => b.addEventListener('click', () => jalankan({ mode: b.dataset.ledMode })));
    toggle.addEventListener('click', () => jalankan({ mode: 'manual', on: !nyala() }));

    ['control', 'status'].forEach((n) => bus.addEventListener(n, tampil));
    bus.addEventListener('tanpa-firebase', () => {
        $('[data-bind="led-mode-teks"]').textContent = 'Tidak tersedia: browser tidak tersambung ke Firebase.';
    });
}

function pasangInterval() {
    const tombol = $$('[data-interval]');
    if (!tombol.length) return;

    const status = $('[data-interval-status]');
    if (!cfg.firebase) {
        status.textContent = 'Tidak tersedia: Firebase belum dikonfigurasi di server.';
        return;
    }

    bus.addEventListener('settings', () => {
        const sekarang = Number(state.settings?.interval_minutes);
        tombol.forEach((b) => {
            b.disabled = false;
            b.setAttribute('aria-pressed', String(Number(b.dataset.interval) === sekarang));
        });
        status.textContent = sekarang ? '' : 'Perangkat belum menetapkan interval. Pilih salah satu untuk menyimpannya.';
    });

    bus.addEventListener('tanpa-firebase', () => {
        status.textContent = 'Tidak tersedia: browser tidak tersambung ke Firebase.';
    });

    tombol.forEach((b) =>
        b.addEventListener('click', async () => {
            status.textContent = 'Menyimpan…';
            try {
                await kirim(cfg.url.interval, { minutes: Number(b.dataset.interval) });
                status.textContent = 'Tersimpan. Perangkat memakai interval baru pada siklus berikutnya.';
            } catch (e) {
                status.textContent = e.message;
            }
        }),
    );
}

export function pasangKontrol() {
    pasangAmbil();
    pasangLed();
    pasangInterval();
}
