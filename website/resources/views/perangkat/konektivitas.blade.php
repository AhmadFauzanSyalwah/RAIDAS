@extends('layouts.app', [
    'bagian' => 'perangkat',
    'judul' => 'Konektivitas',
    'ket' => 'Status koneksi sinkronisasi dan penerimaan data perangkat IoT'
])

@php
    $terbaruAman = is_array($terbaru ?? null) ? $terbaru : [];
    $diterimaAwal = $terbaruAman['diterima'] ?? ($terbaruAman['diterima_at'] ?? ($terbaruAman['at'] ?? null));
    if (is_string($diterimaAwal) && filled($diterimaAwal)) {
        $diterimaAwal = \Illuminate\Support\Carbon::parse($diterimaAwal);
    } elseif (! ($diterimaAwal instanceof \Carbon\CarbonInterface)) {
        $diterimaAwal = null;
    }

    $jumlahPerangkat = isset($perangkat) && method_exists($perangkat, 'count')
        ? $perangkat->count()
        : (is_array($perangkat ?? null) ? count($perangkat) : 0);
@endphp

@section('content')
    <style>
        .konek-wrap .c {
            padding: 34px 36px !important;
            min-height: 360px !important;
            border-radius: 18px !important;
        }
        .konek-wrap .head {
            margin-bottom: 18px !important;
        }
        .konek-wrap .head h3 {
            font-size: 21px !important;
        }
        .konek-wrap .row {
            padding: 18px 0 !important;
            font-size: 16px !important;
            gap: 16px !important;
        }
        .konek-wrap .row > b {
            font-size: 16.5px !important;
        }
        .konek-wrap .btn,
        .konek-wrap a.btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            padding: 11px 22px !important;
            min-height: 42px;
            border-radius: 11px !important;
        }
        .konek-wrap .btn:hover,
        .konek-wrap a.btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
        .konek-wrap .note {
            margin-top: 20px !important;
            padding: 14px 18px !important;
            font-size: 14.5px !important;
            line-height: 1.6 !important;
            border-radius: 12px !important;
        }
        .konek-val-wrap {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .konek-val-wrap .bdg {
            font-size: 13.5px !important;
            padding: 5px 14px !important;
            font-weight: 700 !important;
        }
    </style>

    <div class="konek-wrap">
        <div class="c" id="konektivitas">
            <div class="head">
                <h3>Konektivitas</h3>
                <a class="btn d" href="{{ route('perangkat') }}">Lihat Status Perangkat</a>
            </div>

            <div class="row">
                <span>Koneksi browser ke Firebase</span>
                <span class="konek-val-wrap">
                    <b data-bind="koneksi">Memeriksa…</b>
                    <span class="bdg nt" data-bind="badge-koneksi">Memeriksa</span>
                </span>
            </div>

            <div class="row">
                <span>Sinkronisasi node RAIDAS</span>
                <span class="konek-val-wrap">
                    <b data-bind="sinkron-raidas">Menunggu…</b>
                    <span class="bdg nt" data-bind="badge-raidas">Menunggu</span>
                </span>
            </div>

            <div class="row">
                <span>Data terakhir diterima server</span>
                <b data-bind="diterima-server">
                    {{ $diterimaAwal ? $diterimaAwal->translatedFormat('j M Y, H.i') : 'Belum ada data' }}
                </b>
            </div>

            <div class="row">
                <span>Jumlah perangkat terdaftar</span>
                <b>{{ $jumlahPerangkat }} perangkat</b>
            </div>

            <p class="note">
                Status perangkat berubah menjadi Tidak aktif bila tidak ada data selama 2,5 kali interval pemantauan.
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const elKoneksi = document.querySelector('[data-bind="koneksi"]');
            const elBadgeKoneksi = document.querySelector('[data-bind="badge-koneksi"]');
            const elSinkronRaidas = document.querySelector('[data-bind="sinkron-raidas"]');
            const elBadgeRaidas = document.querySelector('[data-bind="badge-raidas"]');
            const elDiterima = document.querySelector('[data-bind="diterima-server"]');

            const setBadge = (el, teks, kelas) => {
                if (!el) return;
                el.textContent = teks;
                el.classList.remove('sf', 'wb', 'db', 'nt');
                el.classList.add(kelas);
            };

            const setKoneksiUi = (terhubung, teksKeterangan = null) => {
                if (elKoneksi) {
                    elKoneksi.textContent = teksKeterangan || (terhubung ? 'Terhubung' : 'Terputus');
                }
                if (terhubung) {
                    setBadge(elBadgeKoneksi, 'ONLINE', 'sf');
                } else {
                    setBadge(elBadgeKoneksi, teksKeterangan ? 'OFFLINE' : 'TERPUTUS', 'wb');
                }
            };

            const fmtWaktu = (raw) => {
                if (!raw) return null;
                const d = typeof raw === 'number'
                    ? new Date(raw < 1e12 ? raw * 1000 : raw)
                    : new Date(raw);
                if (Number.isNaN(d.getTime())) return String(raw);
                return d.toLocaleString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                });
            };

            const perbaruiWaktuTerima = (raw) => {
                const teks = fmtWaktu(raw);
                if (teks && elDiterima) {
                    elDiterima.textContent = teks;
                }
            };

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r || typeof r !== 'object') return;
                setKoneksiUi(true, 'Terhubung');
                if (elSinkronRaidas) elSinkronRaidas.textContent = 'Aktif (Event)';
                setBadge(elBadgeRaidas, 'SINKRON', 'sf');
                perbaruiWaktuTerima(r.diterima ?? r.diterima_at ?? r.at ?? r.waktu_pemantauan ?? Date.now());
            });

            window.addEventListener('online', () => {
                if (elKoneksi && elKoneksi.textContent === 'Tidak ada jaringan') {
                    setKoneksiUi(false, 'Menyambungkan…');
                }
            });

            window.addEventListener('offline', () => {
                setKoneksiUi(false, 'Tidak ada jaringan');
            });

            const cfg = window.RAIDAS?.firebase || null;
            if (!window.firebase || !cfg || !cfg.databaseURL) {
                setKoneksiUi(false, 'Tidak terkonfigurasi');
                if (elSinkronRaidas) elSinkronRaidas.textContent = 'Firebase belum aktif';
                setBadge(elBadgeRaidas, 'LOKAL', 'nt');
                return;
            }

            try {
                if (!window.firebase.apps?.length) {
                    window.firebase.initializeApp(cfg);
                }
                const db = window.firebase.database();

                db.ref('.info/connected').on('value', (snap) => {
                    const connected = Boolean(snap.val());
                    setKoneksiUi(connected, connected ? 'Terhubung' : 'Terputus');
                });

                db.ref('RAIDAS').on('value', (snap) => {
                    const val = snap.val();
                    if (!val) {
                        if (elSinkronRaidas) elSinkronRaidas.textContent = 'Kosong / Menunggu data';
                        setBadge(elBadgeRaidas, 'KOSONG', 'nt');
                        return;
                    }

                    if (elSinkronRaidas) elSinkronRaidas.textContent = 'Aktif';
                    setBadge(elBadgeRaidas, 'SINKRON', 'sf');

                    const waktuBaru = val.diterima
                        ?? val.diterima_at
                        ?? val.at
                        ?? val.waktu_pemantauan
                        ?? val.kamera?.at
                        ?? val.pencahayaan?.updated_at
                        ?? null;

                    if (waktuBaru) {
                        perbaruiWaktuTerima(waktuBaru);
                    }
                });
            } catch (_) {
                setKoneksiUi(false, 'Gagal memuat Firebase');
                if (elSinkronRaidas) elSinkronRaidas.textContent = 'Error koneksi';
                setBadge(elBadgeRaidas, 'ERROR', 'db');
            }
        });
    </script>
@endsection