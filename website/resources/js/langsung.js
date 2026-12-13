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
    maximumFractionDigits: 2,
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
let adaSettingsPerangkat = false;

const validAngka = (nilai) =>
    nilai !== null &&
    nilai !== undefined &&
    nilai !== '' &&
    Number.isFinite(Number(nilai));

const ambilAngka = (nilai) =>
    validAngka(nilai) ? Number(nilai) : null;

const ambilField = (...nilai) =>
    nilai.find((item) => item !== null && item !== undefined);

function konversiKeMenit(nilai, { isDetik = false } = {}) {
    const n = Number(nilai);
    if (!Number.isFinite(n) || n <= 0) return null;

    if (isDetik) {
        return n === 10 ? 10 / 60 : n / 60;
    }

    if (Number.isInteger(n) && [10, 1800, 3600, 7200].includes(n)) {
        return n === 10 ? 10 / 60 : n / 60;
    }

    return n;
}

function terapkanIntervalBaru(nilai, { isDetik = false, resetLastAt = false } = {}) {
    const menitBaru = konversiKeMenit(nilai, { isDetik });
    if (menitBaru === null) return;

    const berubah = Math.abs(menitBaru - interval) >= 0.0001;
    interval = menitBaru;

    if (resetLastAt || (berubah && (!lastAt || Date.now() / 1000 - lastAt > menitBaru * 60))) {
        lastAt = Date.now() / 1000;
    }

    hitungMundur();
}

// Normalisasi status LED.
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
        VALID: 'sf',
        Netral: 'wb',
        Sedang: 'wb',
        Siaga: 'wb',
        Menyala: 'wb',
        GELAP: 'wb',
        Bahaya: 'db',
        Tinggi: 'db',
        Banyak: 'db',
        TIDAK_VALID: 'db',
    })[label] ?? 'nt';

// Membaca struktur Firebase terbaru.
// Mendukung field air di root RAIDAS maupun di dalam ketinggian_air.
function normalisasi(v) {
    const air = v.ketinggian_air ?? {};
    const keruh = v.kekeruhan_air ?? {};
    const cahaya = v.pencahayaan ?? {};
    const pengaturan = v.pengaturan ?? {};

    const statusSensorAir = ambilField(
        air.status_sensor,
        air.status_sensor_ketinggian_air,
        v.status_sensor
    );

    const statusAir = ambilField(
        air.status_air,
        v.status_air
    );

    let water = ambilAngka(
        ambilField(
            air.tinggi_air_cm,
            air.ketinggian_air_cm,
            v.tinggi_air_cm,
            v.ketinggian_air_cm
        )
    );

    const distance = ambilAngka(
        ambilField(
            air.jarak_sensor_cm,
            v.jarak_sensor_cm
        )
    );

    const percentage = ambilAngka(
        ambilField(
            air.persentase,
            v.persentase
        )
    );

    // Jika sensor tidak valid, nilai air tidak dianggap sebagai pembacaan valid.
    if (
        String(statusSensorAir ?? '').toUpperCase() === 'TIDAK_VALID' ||
        String(statusAir ?? '').toUpperCase() === 'TIDAK_VALID'
    ) {
        water = null;
    }

    return {
        at: Date.now() / 1000,

        // Sensor ketinggian air.
        water,
        distance,
        percentage,
        statusAir,
        statusSensorAir,

        // Sensor kekeruhan.
        adc: ambilAngka(
            ambilField(keruh.nilai_adc, v.nilai_adc_kekeruhan)
        ),

        teganganAdc: ambilAngka(
            ambilField(keruh.tegangan_adc, v.tegangan_adc_kekeruhan)
        ),

        teganganSensor: ambilAngka(
            ambilField(keruh.tegangan_sensor, v.tegangan_sensor_kekeruhan)
        ),

        turb: ambilAngka(
            ambilField(
                keruh.nilai_ntu,
                keruh.ntu,
                v.nilai_ntu,
                v.ntu
            )
        ),

        statusSensorKeruh: ambilField(
            keruh.status_sensor,
            v.status_sensor_kekeruhan
        ) ?? null,

        // Sensor pencahayaan.
        lux: ambilAngka(cahaya.intensitas_cahaya),

        statusCahaya: cahaya.status_cahaya ?? null,
        statusLampu: cahaya.status_lampu ?? null,
        modeLampu: cahaya.mode_lampu ?? null,

        // Koneksi perangkat.
        statusKoneksi: pengaturan.status_koneksi ?? null,

        requestId: ambilAngka(v.request_id ?? air.request_id),

        image: null,
        yolo: null,
    };
}

// Membaca kontrol dan status aktual LED.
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

        command: perintahLed,
        actual: cahaya.status_lampu ?? null,
    };
}

// Klasifikasi data sensor.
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

    // Data utama sensor air.
    teks(
        'air',
        r.water !== null ? angka.format(r.water) : '–'
    );

    teks(
        'jarak-sensor',
        r.distance !== null ? angka.format(r.distance) : '–'
    );

    teks(
        'persentase-air',
        r.percentage !== null ? `${angka.format(r.percentage)}%` : '–'
    );

    teks('status-air', r.statusAir ?? 'Belum tersedia');
    teks('status-sensor-air', r.statusSensorAir ?? 'Belum tersedia');

    // Status keseluruhan menggunakan status aktual Firebase jika tersedia.
    teks(
        'status-teks',
        r.statusAir ?? k.status
    );

    // Data kekeruhan.
    teks('keruh', r.adc !== null ? angka.format(r.adc) : '–');

    teks(
        'tegangan-adc',
        r.teganganAdc !== null ? angka.format(r.teganganAdc) : '–'
    );

    teks(
        'tegangan-sensor',
        r.teganganSensor !== null ? angka.format(r.teganganSensor) : '–'
    );

    teks('status-sensor-keruh', r.statusSensorKeruh ?? 'Belum tersedia');

    // Data pencahayaan.
    teks(
        'lux',
        r.lux !== null ? angka.format(r.lux) : '–'
    );

    teks('status-cahaya', r.statusCahaya ?? 'Belum tersedia');
    teks('status-lampu', r.statusLampu ?? 'Belum tersedia');

    teks('cahaya', k.cahaya ?? 'Belum tersedia');

    // Koneksi ESP32.
    teks('status-perangkat', r.statusKoneksi ?? 'Belum tersedia');

    badge('level-air', r.statusAir ?? k.air);
    badge('level-keruh', k.keruh);

    teks('level-keruh-teks', k.keruh ?? 'Belum dikalibrasi');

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
        r.water !== null ? `${angka.format(r.water)} cm` : '–',
        r.adc !== null ? `${angka.format(r.adc)} ADC` : '–',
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

const labelInterval = (menit) => {
    const nilaiMenit = Number(menit);
    if (!Number.isFinite(nilaiMenit) || nilaiMenit <= 0) {
        return '10 detik';
    }
    if (nilaiMenit < 1) {
        return `${Math.max(1, Math.round(nilaiMenit * 60))} detik`;
    }
    return nilaiMenit % 60 === 0
        ? `${nilaiMenit / 60} jam`
        : `${nilaiMenit} menit`;
};

const formatDurasiSisa = (detik) => {
    const d = Math.max(0, Math.ceil(detik));
    if (d < 60) {
        return `${d} detik`;
    }
    return `${Math.ceil(d / 60)} menit`;
};

function hitungMundur() {
    const el = $('[data-bind="hitung"]');

    if (!el || !lastAt) return;

    const total = Math.max(1, interval * 60);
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
            `Pembaruan otomatis berikutnya dalam ${formatDurasiSisa(sisa)} (tiap ${labelInterval(interval)})`;
    } else if (-sisa < 120) {
        el.textContent = 'Menunggu data berikutnya dari perangkat.';
    } else {
        const terlambatDetik = -sisa;
        const ketTerlambat = terlambatDetik < 60
            ? `${Math.floor(terlambatDetik)} detik`
            : `${Math.floor(terlambatDetik / 60)} menit`;
        el.textContent =
            `Data berikutnya terlambat ${ketTerlambat}. Periksa koneksi perangkat bila terus terlambat.`;
    }
}

function tampilkanLed() {
    const lampu = state.reading?.statusLampu;

    const label = lampu ?? 'Belum dilaporkan';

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
                : 'Koneksi ke Firebase terputus. Data di layar mungkin belum terbaru.',
            true
        );

        emit('connection', state.connected);
    });

    // Memantau seluruh data RAIDAS.
    onValue(
        ref(db, 'RAIDAS'),
        (s) => {
            const v = s.val();

            if (!v || typeof v !== 'object') {
                return;
            }

            const pengaturan = v.pengaturan ?? {};
            const kontrol = v.kontrol ?? {};
            const detikInterval =
                pengaturan.interval_detik ??
                kontrol.interval_detik ??
                kontrol.interval?.interval_detik ??
                null;
            const menitInterval =
                pengaturan.interval_menit ??
                kontrol.interval_menit ??
                kontrol.interval?.interval_menit ??
                null;

            if (!adaSettingsPerangkat) {
                if (detikInterval !== null && detikInterval !== undefined) {
                    terapkanIntervalBaru(detikInterval, { isDetik: true });
                    const menitKonversi = konversiKeMenit(detikInterval, { isDetik: true });
                    state.settings = {
                        ...(state.settings || {}),
                        interval_seconds: Number(detikInterval),
                        interval_minutes: menitKonversi,
                    };
                    emit('settings', state.settings);
                } else if (menitInterval !== null && menitInterval !== undefined) {
                    terapkanIntervalBaru(menitInterval, { isDetik: false });
                    const menitKonversi = konversiKeMenit(menitInterval, { isDetik: false });
                    state.settings = {
                        ...(state.settings || {}),
                        interval_minutes: menitKonversi,
                        interval_seconds: Math.round(menitKonversi * 60),
                    };
                    emit('settings', state.settings);
                }
            }

            // Normalisasi pembacaan sensor.
            state.reading = normalisasi(v);

            // Normalisasi kontrol LED.
            const hasilLed = normalisasiKontrol(v);

            state.control = hasilLed.control;
            state.status = hasilLed.status;

            // Perbarui tampilan.
            tampilkanPembacaan(state.reading);

            // Beritahu modul aplikasi.
            emit('reading', state.reading);
            emit('control', state.control);
            emit('status', state.status);

            // Event untuk halaman kontrol LED.
            window.dispatchEvent(
                new CustomEvent('raidas:led', {
                    detail: {
                        mode: state.control.led_mode,
                        perintah: hasilLed.command,
                        status: hasilLed.actual,
                    },
                })
            );

            // Event untuk grafik realtime.
            window.dispatchEvent(
                new CustomEvent('raidas:reading', {
                    detail: {
                        t: state.reading.at,
                        air: state.reading.water,
                        percentage: state.reading.percentage,
                        distance: state.reading.distance,
                        statusAir: state.reading.statusAir,
                        statusSensorAir: state.reading.statusSensorAir,
                        adc: state.reading.adc,
                        turb: state.reading.turb,
                        lux: state.reading.lux,
                        statusLampu: state.reading.statusLampu,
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

    // Memantau perubahan interval dari node settings perangkat.
    if (cfg.deviceKey) {
        onValue(
            ref(db, `devices/${cfg.deviceKey}/settings`),
            (snap) => {
                const set = snap.val();
                if (!set || typeof set !== 'object') return;

                adaSettingsPerangkat = true;
                state.settings = set;
                emit('settings', set);

                if (set.interval_seconds !== undefined && set.interval_seconds !== null) {
                    terapkanIntervalBaru(set.interval_seconds, { isDetik: true });
                } else if (set.interval_minutes !== undefined && set.interval_minutes !== null) {
                    terapkanIntervalBaru(set.interval_minutes, { isDetik: false });
                }
            },
            (error) => {
                console.warn('Gagal membaca devices/settings:', error);
            }
        );
    }

    // Memantau penyelesaian perintah capture.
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
}

export function mulai() {
    hitungMundur();

    setInterval(hitungMundur, 1000);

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