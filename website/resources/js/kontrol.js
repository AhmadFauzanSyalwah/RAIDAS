import { bus, state } from './langsung.js';
import { $, $$ } from './umum.js';

const cfg = window.RAIDAS;
const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function kirim(url, body = {}) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const pesan = {
            401: 'Sesi habis. Masuk lagi.',
            419: 'Sesi habis. Muat ulang halaman.',
        }[res.status];
        throw new Error(data.message || pesan || 'Permintaan gagal.');
    }
    return { status: res.status, data };
}

function pasangAmbil() {
    const tombol = $$('[data-aksi="ambil"]');
    if (!tombol.length) return;

    const status = $$('[data-ambil-status]');
    const tulis = (t) => status.forEach((s) => (s.textContent = t));
    const kunci = (ya) => tombol.forEach((b) => (b.disabled = ya));

    let menungguId = null;
    let timer = null;
    let pollTimer = null;
    let aktifController = null;
    let sedangMenunggu = false;
    let sudahMemuatUlang = false;
    let penandaAcuan = '';

    const ambilPenandaHalaman = (doc) => {
        const waktu = doc.querySelector('[data-bind="waktu"]')?.textContent?.trim() ?? '';
        const sampah = doc.querySelector('[data-bind="level-sampah-teks"]')?.textContent?.trim() ?? '';
        const barisPertama = doc.querySelector('.beranda-table-card tbody tr')?.textContent?.replace(/\s+/g, ' ').trim() ?? '';
        return `${waktu}|${sampah}|${barisPertama}`;
    };

    const bersihkanTimer = () => {
        if (timer) {
            clearTimeout(timer);
            timer = null;
        }
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        if (aktifController) {
            aktifController.abort();
            aktifController = null;
        }
    };

    const selesaiMenunggu = (pesan, reload = false) => {
        if (reload && sudahMemuatUlang) return;
        if (reload) sudahMemuatUlang = true;

        bersihkanTimer();
        menungguId = null;
        sedangMenunggu = false;
        kunci(false);
        tulis(pesan);

        if (reload) {
            setTimeout(() => window.location.reload(), 250);
        }
    };

    const cekSekali = async () => {
        if (!sedangMenunggu || sudahMemuatUlang) return;

        if (aktifController) {
            aktifController.abort();
        }
        aktifController = new AbortController();
        const timeoutId = setTimeout(() => aktifController?.abort(), 4000);

        try {
            const urlCek = new URL(window.location.href);
            urlCek.searchParams.set('_cb', String(Date.now()));

            const res = await fetch(urlCek.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: aktifController.signal,
            });
            clearTimeout(timeoutId);
            if (!res.ok || !sedangMenunggu || sudahMemuatUlang) return;

            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const penandaBaru = ambilPenandaHalaman(doc);

            if (penandaBaru && penandaBaru !== penandaAcuan) {
                selesaiMenunggu('Hasil prediksi & data terbaru masuk. Memperbarui tampilan…', true);
            }
        } catch (_) {
            clearTimeout(timeoutId);
        }
    };

    const mulaiCekPembaruan = () => {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(cekSekali, 1500);
    };

    if (!cfg.firebase) {
        kunci(true);
        tulis('Tidak tersedia: Firebase belum dikonfigurasi di server.');
        return;
    }

    tombol.forEach((b) =>
        b.addEventListener('click', async () => {
            if (sedangMenunggu) return;

            kunci(true);
            bersihkanTimer();
            sedangMenunggu = true;
            sudahMemuatUlang = false;
            penandaAcuan = ambilPenandaHalaman(document);
            tulis('Mengirim perintah ambil data ke perangkat…');

            try {
                const { data: d } = await kirim(cfg.url.ambil);
                menungguId = d.request_id ? Number(d.request_id) : null;

                if (state.connected === false) {
                    tulis('Perintah terkirim ke Firebase, namun koneksi browser sedang terputus. Menunggu perangkat…');
                } else {
                    tulis('Perintah terkirim. Menunggu hasil foto & prediksi CNN…');
                }

                mulaiCekPembaruan();

                const batasDetik = Number(cfg.tungguDetik) || 120;
                timer = setTimeout(() => {
                    selesaiMenunggu(
                        `Perangkat belum menanggapi dalam ${batasDetik} detik. Pastikan perangkat menyala & terhubung Wi-Fi, lalu klik lagi untuk mencoba.`,
                        false,
                    );
                }, batasDetik * 1000);
            } catch (e) {
                selesaiMenunggu(e.message, false);
            }
        }),
    );

    bus.addEventListener('capture-done', (e) => {
        if (!sedangMenunggu || sudahMemuatUlang) return;
        const reqId = e.detail?.requestId ? Number(e.detail.requestId) : null;
        if (!menungguId || !reqId || reqId === menungguId) {
            selesaiMenunggu('Pengambilan data selesai. Memperbarui tampilan…', true);
        }
    });
}

function pasangLed() {
    const mode = $$('[data-led-mode]');
    if (!mode.length) return;

    const toggle = $('[data-led-toggle]');
    const status = $('[data-led-status]');
    const keterangan = {
        otomatis: 'Mode otomatis: LED menyala sendiri saat kondisi gelap.',
        manual: 'Mode manual: LED dinyalakan dan dimatikan dari sini.',
    };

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

    const cocokDenganState = (b) => {
        const detikState = Number(state.settings?.interval_seconds);
        const detikTombol = Number(b.dataset.intervalDetik);
        if (detikState > 0 && detikTombol > 0) {
            return Math.abs(detikState - detikTombol) < 0.5;
        }

        const sekarang = Number(state.settings?.interval_minutes);
        if (!Number.isFinite(sekarang) || sekarang <= 0) return false;

        const targetMenit = Number(b.dataset.interval);
        return Math.abs(targetMenit - sekarang) < 0.001;
    };

    const renderTombol = () => {
        let adaAktif = false;
        tombol.forEach((b) => {
            b.disabled = false;
            const aktif = cocokDenganState(b);
            if (aktif) adaAktif = true;
            b.setAttribute('aria-pressed', String(aktif));
        });
        status.textContent = adaAktif
            ? ''
            : 'Perangkat belum menetapkan interval. Pilih salah satu untuk menyimpannya.';
    };

    if (state.settings) {
        renderTombol();
    }

    bus.addEventListener('settings', renderTombol);

    bus.addEventListener('tanpa-firebase', () => {
        status.textContent = 'Tidak tersedia: browser tidak tersambung ke Firebase.';
    });

    tombol.forEach((b) =>
        b.addEventListener('click', async () => {
            status.textContent = 'Menyimpan…';
            tombol.forEach((btn) => (btn.disabled = true));

            try {
                const detikTombol = Number(b.dataset.intervalDetik);
                const payload = detikTombol > 0
                    ? { seconds: detikTombol, minutes: Number(b.dataset.interval) }
                    : { minutes: Number(b.dataset.interval) };

                const { data } = await kirim(cfg.url.interval, payload);

                state.settings = {
                    ...(state.settings || {}),
                    interval_minutes: data.interval_minutes ?? payload.minutes,
                    interval_seconds:
                        data.interval_seconds ??
                        payload.seconds ??
                        Math.round(payload.minutes * 60),
                };

                renderTombol();
                status.textContent = 'Tersimpan. Perangkat memakai interval baru pada siklus berikutnya.';
            } catch (e) {
                renderTombol();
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