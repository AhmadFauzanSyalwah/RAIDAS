
import { initializeApp } from 'firebase/app';
import { getAuth, signInWithCustomToken } from 'firebase/auth';
import { getDatabase, onValue, ref } from 'firebase/database';
import { $, $$, tampilkanBanner } from './umum.js';

const cfg = window.RAIDAS || {};

const A = cfg.ambang || {
    air: { aman: 10, netral: 20, bahaya: 30 },
    kekeruhan: { rendah: 25, sedang: 50, tinggi: 100 },
    sampah: { rendah: 20, sedang: 50, banyak: 75 },
    gelap_lux: 50,
};

const angka = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 1,
});

export const bus = new EventTarget();

export const state = {
    reading: null,
    control: null,
    settings: null,
    status: null,
    connected: null,
};

const emit = (nama, detail) =>
    bus.dispatchEvent(new CustomEvent(nama, { detail }));

let interval = cfg.intervalMenit || 5;
let lastAt = cfg.lastAt || null;

const validAngka = (nilai) =>
    nilai !== null &&
    nilai !== undefined &&
    nilai !== '' &&
    Number.isFinite(Number(nilai));

const ambilAngka = (nilai) =>
    validAngka(nilai) ? Number(nilai) : null;

// Normalisasi status LED dari Firebase menjadi boolean.
function normalisasiLed(nilai) {
    if (typeof nilai === 'boolean') {
        return nilai;
    }

    const hasil = String(nilai ?? '').trim().toUpperCase();

    return ['ON', 'NYALA', 'MENYALA', 'TRUE', '1'].includes(hasil);
}

// Normalisasi mode LED.
function normalisasiModeLed(nilai) {
    const hasil = String(nilai ?? '').trim().toLowerCase();

    return hasil === 'manual' ? 'manual' : 'otomatis';
}

function bagian(detik, opsi) {
    const hasil = {};

    new Intl.DateTimeFormat('id-ID', {
        timeZone: cfg.timezone || 'Asia/Makassar',
        hourCycle: 'h23',
        ...opsi,
    })
        .formatToParts(new Date(detik * 1000))
        .forEach((p) => {
            hasil[p.type] = p.value;
        });

    return hasil;
}

export function tanggalLengkap(detik) {
    const p = bagian(detik, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });

    return `${p.day} ${p.month} ${p.year}, ${p.hour}.${p.minute}`;
}

export function tanggalJam(detik) {
    const p = bagian(detik, {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    return `${p.day} ${p.month}, ${p.hour}:${p.minute}:${p.second}`;
}

export function jamSaja(detik) {
    const p = bagian(detik, {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    return `${p.hour}:${p.minute}:${p.second}`;
}

export const kelasBadge = (label) =>
    ({
        Aman: 'sf',
        Rendah: 'sf',
        Aktif: 'sf',
        NORMAL: 'sf',
        Netral: 'wb',
        Sedang: 'wb',
        Siaga: 'wb',
        Menyala: 'wb',
        GELAP: 'wb',
        Bahaya: 'db',
        Tinggi: 'db',
        Banyak: 'db',
    })[label] ?? 'nt';

// Mengambil data sesuai struktur Firebase /RAIDAS.
function normalisasi(v) {
    const air = v.ketinggian_air ?? {};
    const keruh = v.kekeruhan_air ?? {};
    const cahaya = v.pencahayaan ?? {};

    const statusSensorAir = air.status_sensor ?? null;
    const statusAir = air.status_air ?? null;

    let water = ambilAngka(
        air.ketinggian_air_cm ?? air.tinggi_air_cm
    );

    // Jika sensor tidak valid, tampilkan 0.
    if (
        statusSensorAir === 'TIDAK_VALID' ||
        statusAir === 'TIDAK_VALID'
    ) {
        water = 0;
    }

    return {
        // Waktu data diterima browser.
        at: Date.now() / 1000,

        water,
        distance: ambilAngka(air.jarak_sensor_cm),

        adc: ambilAngka(keruh.nilai_adc),
        teganganAdc: ambilAngka(keruh.tegangan_adc),
        teganganSensor: ambilAngka(keruh.tegangan_sensor),

        turb: ambilAngka(keruh.nilai_ntu ?? keruh.ntu),

        lux: ambilAngka(cahaya.intensitas_cahaya),

        statusAir,
        statusSensorAir,
        statusSensorKeruh: keruh.status_sensor ?? null,
        statusCahaya: cahaya.status_cahaya ?? null,
        statusLampu: cahaya.status_lampu ?? null,

        requestId: ambilAngka(v.request_id ?? air.request_id),
        image: null,
        yolo: null,
    };
}

// Membaca kontrol dan status LED dari struktur Firebase.
function normalisasiKontrol(v) {
    const kontrol = v.kontrol ?? {};
    const cahaya = v.pencahayaan ?? {};

    const perintahLed = kontrol.led ?? null;
    const statusAktualLed = cahaya.status_lampu ?? perintahLed;

    return {
        control: {
            led_mode: normalisasiModeLed(
                kontrol.mode_led ?? cahaya.mode_lampu
            ),

            led_on: normalisasiLed(perintahLed),
        },

        status: {
            led_on: normalisasiLed(statusAktualLed),
        },
    };
}

// Klasifikasi hanya dilakukan jika nilai numeriknya tersedia.
export function klasifikasi(r) {
    let air = null;
    let keruh = null;
    let sampah = null;
    let cahaya = null;

    if (r.water !== null) {
        air =
            r.water >= A.air.bahaya
                ? 'Bahaya'
                : r.water >= A.air.netral
                    ? 'Netral'
                    : 'Aman';
    }

    // ADC tidak digunakan untuk klasifikasi kekeruhan.
    // Klasifikasi kekeruhan menggunakan nilai NTU.
    if (r.turb !== null) {
        keruh =
            r.turb >= A.kekeruhan.tinggi
                ? 'Tinggi'
                : r.turb >= A.kekeruhan.sedang
                    ? 'Sedang'
                    : 'Rendah';
    }

    const luas =
        r.yolo && validAngka(r.yolo.coverage_pct)
            ? Number(r.yolo.coverage_pct)
            : null;

    if (luas !== null) {
        sampah =
            luas >= A.sampah.banyak
                ? 'Banyak'
                : luas >= A.sampah.sedang
                    ? 'Sedang'
                    : 'Rendah';
    }

    if (r.lux !== null) {
        cahaya =
            r.lux < A.gelap_lux
                ? 'Gelap'
                : 'Terang';
    }

    const skor = Math.max(
        air ? { Aman: 0, Netral: 1, Bahaya: 2 }[air] : 0,
        keruh ? { Rendah: 0, Sedang: 1, Tinggi: 2 }[keruh] : 0,
        sampah ? { Rendah: 0, Sedang: 1, Banyak: 2 }[sampah] : 0,
    );

    const adaDataKlasifikasi =
        air !== null || keruh !== null || sampah !== null;

    return {
        air,
        keruh,
        sampah,
        cahaya,
        status: adaDataKlasifikasi
            ? ['Aman', 'Netral', 'Bahaya'][skor]
            : 'Belum tersedia',
    };
}

const teks = (nama, nilai) => {
    $$(`[data-bind="${nama}"]`).forEach((el) => {
        el.textContent = nilai;
    });
};

function badge(nama, label) {
    $$(`[data-bind="${nama}"]`).forEach((el) => {
        el.textContent = label ?? '–';

        el.classList.remove('sf', 'wb', 'db', 'nt');
        el.classList.add(kelasBadge(label));
    });
}

function tampilkanPembacaan(r) {
    const k = klasifikasi(r);

    $$('[data-kosong]').forEach((el) => {
        el.hidden = true;
    });

    teks('waktu', tanggalLengkap(r.at));
    teks('jam', tanggalLengkap(r.at).slice(-5));

    teks('air', r.water !== null ? angka.format(r.water) : '0');
    teks('keruh', r.adc !== null ? angka.format(r.adc) : '0');
    teks('lux', r.lux !== null ? angka.format(r.lux) : '–');
    teks('jarak-sensor', r.distance !== null ? angka.format(r.distance) : '–');
    teks('tegangan-adc', r.teganganAdc !== null ? angka.format(r.teganganAdc) : '0');
    teks('tegangan-sensor', r.teganganSensor !== null ? angka.format(r.teganganSensor) : '–');

    teks('status-air', r.statusAir ?? 'Belum tersedia');
    teks('status-sensor-air', r.statusSensorAir ?? 'Belum tersedia');
    teks('status-sensor-keruh', r.statusSensorKeruh ?? 'Belum tersedia');
    teks('status-cahaya', r.statusCahaya ?? 'Belum tersedia');
    teks('status-lampu', r.statusLampu ?? 'Belum tersedia');

    badge('level-air', k.air);
    badge('level-keruh', k.keruh);

    teks('level-keruh-teks', k.keruh ?? 'Belum dikalibrasi');
    teks('cahaya', k.cahaya ?? 'Belum tersedia');

    tampilkanLed();

    lastAt = r.at;

    hitungMundur();
    tambahBaris(r, k);
}

function tambahBaris(r, k) {
    const tbody = $('[data-live-rows]');

    if (!tbody || tbody.querySelector(`tr[data-at="${r.at}"]`)) {
        return;
    }

    tbody.querySelector('[data-kosong-baris]')?.remove();

    const tr = document.createElement('tr');
    tr.dataset.at = String(r.at);

    const isi = [
        tanggalJam(r.at),
        tanggalJam(Date.now() / 1000),
        'Otomatis',
        r.water !== null ? `${angka.format(r.water)} cm` : '0 cm',
        r.adc !== null ? `${angka.format(r.adc)} ADC` : '0 ADC',
        k.sampah ?? 'Belum dianalisis',
        k.cahaya ?? 'Belum tersedia',
    ];

    isi.forEach((nilai) => {
        const td = document.createElement('td');
        td.textContent = nilai;
        tr.append(td);
    });

    const td = document.createElement('td');
    const lencana = document.createElement('span');

    lencana.className = `bdg ${kelasBadge(k.status)}`;
    lencana.textContent = k.status;

    td.append(lencana);
    tr.append(td);

    tbody.prepend(tr);

    const batas = Number(tbody.dataset.liveRows) || 6;

    while (tbody.rows.length > batas) {
        tbody.lastElementChild.remove();
    }
}

const labelInterval = (menit) =>
    menit % 60 === 0
        ? `${menit / 60} jam`
        : `${menit} menit`;

function hitungMundur() {
    const el = $('[data-bind="hitung"]');

    if (!el || !lastAt) return;

    const total = interval * 60;
    const lewat = Date.now() / 1000 - lastAt;
    const sisa = total - lewat;

    const bar = $('[data-bind="progres"]');

    if (bar) {
        bar.style.width = `${
            Math.min(100, Math.max(0, (lewat / total) * 100))
        }%`;
    }

    if (sisa > 0) {
        el.textContent =
            `Pembaruan otomatis berikutnya dalam ${Math.ceil(sisa / 60)} menit (tiap ${labelInterval(interval)})`;
    } else if (-sisa < 120) {
        el.textContent = 'Menunggu data berikutnya dari perangkat.';
    } else {
        el.textContent =
            `Data berikutnya terlambat ${Math.floor(-sisa / 60)} menit. Periksa koneksi perangkat bila terus terlambat.`;
    }
}

function tampilkanLed() {
    const lampu = state.reading?.statusLampu;

    const label = lampu
        ? lampu
        : 'Belum dilaporkan';

    teks('led', label);

    teks(
        'led-ket',
        lampu
            ? 'Status lampu dibaca langsung dari Firebase.'
            : 'Perangkat belum melaporkan status lampu.'
    );
}

async function sambung() {
    const app = initializeApp(cfg.firebase);

    const res = await fetch(cfg.url.token, {
        headers: {
            Accept: 'application/json',
        },
        credentials: 'same-origin',
    });

    if (!res.ok) {
        throw new Error(
            (await res.json().catch(() => ({}))).message ||
            'Server menolak permintaan token'
        );
    }

    const hasilToken = await res.json();

    await signInWithCustomToken(
        getAuth(app),
        hasilToken.token
    );

    const db = getDatabase(app);

    // Memantau koneksi Firebase.
    onValue(ref(db, '.info/connected'), (s) => {
        state.connected = s.val() === true;

        teks(
            'koneksi',
            state.connected ? 'Tersambung' : 'Terputus'
        );

        tampilkanBanner(
            state.connected
                ? null
                : 'Koneksi ke Firebase terputus. Mencoba tersambung kembali; data di layar mungkin belum terbaru.',
            true
        );

        emit('connection', state.connected);
    });

    // Membaca struktur Firebase /RAIDAS.
    onValue(
        ref(db, 'RAIDAS'),
        (s) => {
            const v = s.val();

            if (!v || typeof v !== 'object') {
                return;
            }

            // Data sensor.
            state.reading = normalisasi(v);

            // Data kontrol dan status LED.
            const hasilLed = normalisasiKontrol(v);

            state.control = hasilLed.control;
            state.status = hasilLed.status;

            // Perbarui tampilan sensor.
            tampilkanPembacaan(state.reading);

            // Beritahu modul kontrol bahwa data berubah.
            emit('reading', state.reading);
            emit('control', state.control);
            emit('status', state.status);

            window.dispatchEvent(
                new CustomEvent('raidas:reading', {
                    detail: {
                        t: state.reading.at,
                        air: state.reading.water ?? 0,
                        adc: state.reading.adc,
                        turb: state.reading.turb,
                        requestId: state.reading.requestId,
                    },
                })
            );
        },
        (error) => {
            console.error('Gagal membaca Firebase RAIDAS:', error);

            tampilkanBanner(
                'Gagal membaca data RAIDAS dari Firebase.',
                true
            );
        }
    );

    // Memantau status penyelesaian perintah capture.
    if (cfg.deviceKey) {
        onValue(
            ref(db, `devices/${cfg.deviceKey}/commands/capture`),
            (snap) => {
                const cap = snap.val();

                if (!cap || typeof cap !== 'object') return;

                if (
                    cap.status === 'done' ||
                    cap.status === 'selesai' ||
                    cap.completed_at
                ) {
                    emit('capture-done', {
                        requestId: cap.request_id ?? null,
                    });
                }
            },
            () => {
                // Abaikan jika aturan baca node capture belum dibuka.
            }
        );
    }

    // Jangan mengosongkan state.control di sini.
    // Data kontrol akan diisi oleh listener /RAIDAS.
}

export function mulai() {
    // Pastikan angka ketinggian air minimal tampil 0 saat awal dimuat.
    teks('air', '0');

    hitungMundur();

    setInterval(hitungMundur, 30000);

    if (!cfg.firebase) {
        teks('koneksi', 'Belum dikonfigurasi');

        tampilkanBanner(
            'Firebase belum dikonfigurasi di server. Halaman tetap menampilkan data tersimpan di database.'
        );

        emit('tanpa-firebase');

        return;
    }

    sambung().catch((e) => {
        console.error('Koneksi Firebase gagal:', e);

        teks('koneksi', 'Gagal tersambung');

        tampilkanBanner(
            `Tidak bisa tersambung ke Firebase (${e.message}). Data tersimpan di database tetap tampil.`,
            true
        );

        emit('tanpa-firebase');
    });
}
