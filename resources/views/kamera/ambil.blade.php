@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Ambil Gambar',
    'ket' => 'Pengambilan gambar langsung saluran drainase ' . config('raidas.lokasi')
])
@use('App\Support\Klasifikasi')

@php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil);
    }

    $statusRaw = $terbaru['status'] ?? ($terbaru['kelas'] ?? null);
    $statusTampil = filled($statusRaw) ? strtoupper((string) $statusRaw) : null;
    $kelasBadgeStatus = \App\Support\Klasifikasi::kelasBadge($statusRaw);

    $probAngka = isset($terbaru['prob_berisiko']) && is_numeric($terbaru['prob_berisiko'])
        ? max(0, min(100, (float) $terbaru['prob_berisiko'] * (abs((float) $terbaru['prob_berisiko']) <= 1 ? 100 : 1)))
        : null;

    $tingkatTampil = $probAngka !== null
        ? number_format($probAngka, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence']) && is_numeric($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $deteksiTampil = filled($terbaru['deteksi'] ?? null)
        ? strtoupper((string) $terbaru['deteksi'])
        : (filled($terbaru['kelas'] ?? null) ? strtoupper((string) $terbaru['kelas']) : '–');

    $sumberKamera = $terbaru['sumber'] ?? ($terbaru['device_id'] ?? 'Kamera Saluran');
    $urlFoto = $terbaru['gambar'] ?? ($terbaru['foto_url'] ?? ($terbaru['url'] ?? null));

    $statusLower = mb_strtolower((string) ($statusRaw ?? ''));
    if (str_contains($statusLower, 'penuh') || str_contains($statusLower, 'db')) {
        $catatanKondisi = 'Penumpukan sampah terdeteksi tinggi. Segera ambil gambar pembanding setelah pembersihan saluran bila diperlukan.';
    } elseif (str_contains($statusLower, 'kotor') || str_contains($statusLower, 'berisiko') || str_contains($statusLower, 'wb')) {
        $catatanKondisi = 'Terdeteksi penumpukan sampah pada saluran. Pantau secara berkala untuk mencegah penyumbatan.';
    } elseif (str_contains($statusLower, 'bersih') || str_contains($statusLower, 'sf')) {
        $catatanKondisi = 'Saluran dalam kondisi bersih. Pengambilan gambar langsung dapat dipakai untuk verifikasi berkala.';
    } else {
        $catatanKondisi = 'Tekan tombol "Ambil Gambar Sekarang" untuk memicu pengambilan foto terbaru dari kamera.';
    }
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <style>
        .ambil-hero-sub {
            font-size: 12.5px;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .ambil-status-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .ambil-grid {
            align-items: start;
        }
        .ambil-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ambil-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ambil-frame-wrap {
            margin-top: 12px;
            border-radius: 14px;
            overflow: hidden;
        }
        .ambil-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-top: 1px solid var(--bd);
            font-size: 14px;
        }
        .ambil-row:first-of-type {
            border-top: 0;
        }
        .ambil-row > span {
            color: var(--mu);
        }
        .ambil-row > b {
            font-weight: 700;
            color: var(--tx);
            text-align: right;
        }
        .ambil-note-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: rgba(148, 163, 184, 0.08);
            font-size: 13px;
            line-height: 1.5;
            color: var(--tx);
        }
        .ambil-note-box strong {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .ambil-foot-action {
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ambil-modal[hidden] {
            display: none;
        }
        .ambil-modal {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .ambil-modal__backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.76);
            backdrop-filter: blur(3px);
        }
        .ambil-modal__box {
            position: relative;
            z-index: 1;
            width: min(760px, 100%);
            max-height: 90vh;
            overflow: auto;
            border-radius: 16px;
            padding: 18px;
            background: var(--card);
            border: 1px solid var(--bd);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .ambil-modal__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .ambil-modal__body img {
            display: block;
            width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.35);
        }
    </style>

    <div class="hero">
        <div>
            <div class="s">Pengambilan gambar langsung</div>
            <div class="ambil-hero-sub">Tingkat penumpukan terakhir</div>
            <div class="big" data-bind="level-sampah-teks">{{ $tingkatTampil }}</div>
            <p>Picu kamera untuk mengambil gambar kondisi saluran terkini tanpa menunggu jadwal berkala.</p>
        </div>

        <div class="box">
            <div class="s">Pembaruan terakhir</div>
            <b class="m" style="font-size:20px" data-bind="waktu">
                {{ $waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data' }}
            </b>
            <div class="ambil-status-bar">
                <span class="s">Status kondisi:</span>
                @if ($statusTampil)
                    <span class="bdg {{ $kelasBadgeStatus }}" data-bind="status">{{ $statusTampil }}</span>
                @else
                    <span class="bdg nt" data-bind="status">Belum tersedia</span>
                @endif
            </div>
            <button class="btn" type="button" data-aksi="ambil" style="margin-top:12px">
                Ambil Gambar Sekarang
            </button>
            <p class="s" data-ambil-status role="status" style="margin-top:8px"></p>
        </div>
    </div>

    <div class="g g2 ambil-grid">
        <div class="c">
            <div class="ambil-card-head">
                <div>
                    <h3>Pratinjau gambar saluran</h3>
                    <p class="s">Hasil tangkapan terbaru sebelum atau sesudah pemicu kamera</p>
                </div>

                <div class="ambil-actions">
                    @if (filled($urlFoto))
                        <button
                            type="button"
                            class="btn d"
                            data-buka-ambil
                            data-foto-url="{{ $urlFoto }}"
                            data-foto-judul="Pratinjau Gambar — {{ $statusTampil ?? 'Tanpa Status' }}"
                            data-foto-waktu="{{ $waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data' }}"
                        >
                            Perbesar
                        </button>
                    @endif
                    <a class="btn d" href="{{ route('kamera') }}">Lihat Visual Terkini</a>
                </div>
            </div>

            <div class="ambil-frame-wrap">
                @include('partials.kamera', ['t' => $terbaru])
            </div>
        </div>

        <div class="c">
            <h3>Ringkasan hasil deteksi</h3>
            <p class="s" style="margin-top:4px; margin-bottom:10px">
                Data evaluasi model dari gambar saluran terakhir.
            </p>

            <div class="ambil-row">
                <span>Confidence rata-rata</span>
                <b data-bind="confidence">{{ $confidenceTampil }}</b>
            </div>
            <div class="ambil-row">
                <span>Hasil deteksi</span>
                <b data-bind="deteksi">{{ $deteksiTampil }}</b>
            </div>
            <div class="ambil-row">
                <span>Sumber kamera</span>
                <b>{{ $sumberKamera }}</b>
            </div>

            <div class="ambil-note-box">
                <strong>Catatan pengambilan</strong>
                <span>{{ $catatanKondisi }}</span>
            </div>

            <div class="ambil-foot-action">
                <span class="s">Cek riwayat klasifikasi sampah</span>
                <a class="btn d" href="{{ route('riwayat') }}">Lihat Riwayat Prediksi</a>
            </div>
        </div>
    </div>

    {{-- MODAL PRATINJAU FOTO --}}
    <div id="modalAmbilGambar" class="ambil-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modalAmbilJudul">
        <div class="ambil-modal__backdrop" data-tutup-ambil></div>
        <div class="ambil-modal__box">
            <div class="ambil-modal__head">
                <div>
                    <h4 id="modalAmbilJudul" style="margin:0">Pratinjau Gambar Saluran</h4>
                    <div id="modalAmbilWaktu" class="s"></div>
                </div>
                <button type="button" class="btn d" data-tutup-ambil aria-label="Tutup pratinjau">Tutup</button>
            </div>
            <div class="ambil-modal__body">
                <img id="modalAmbilImg" src="" alt="Pratinjau gambar saluran">
                <p id="modalAmbilGagal" class="s" hidden style="margin-top:8px">
                    Gambar tidak dapat dimuat. Pastikan file gambar tersedia dan server aktif.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('modalAmbilGambar');
            const modalImg = document.getElementById('modalAmbilImg');
            const modalJudul = document.getElementById('modalAmbilJudul');
            const modalWaktu = document.getElementById('modalAmbilWaktu');
            const modalGagal = document.getElementById('modalAmbilGagal');

            const tutupModal = () => {
                if (!modal) return;
                modal.hidden = true;
                if (modalImg) modalImg.removeAttribute('src');
                if (modalGagal) modalGagal.hidden = true;
            };

            document.querySelectorAll('[data-buka-ambil]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!modal || !modalImg) return;
                    if (modalGagal) modalGagal.hidden = true;
                    if (modalJudul) modalJudul.textContent = btn.dataset.fotoJudul || 'Pratinjau Gambar Saluran';
                    if (modalWaktu) modalWaktu.textContent = btn.dataset.fotoWaktu || '';
                    modalImg.onerror = () => {
                        if (modalGagal) modalGagal.hidden = false;
                    };
                    modalImg.onload = () => {
                        if (modalGagal) modalGagal.hidden = true;
                    };
                    modalImg.src = btn.dataset.fotoUrl || '';
                    modal.hidden = false;
                });
            });

            document.querySelectorAll('[data-tutup-ambil]').forEach((el) => {
                el.addEventListener('click', tutupModal);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.hidden) {
                    tutupModal();
                }
            });
        });
    </script>
@endsection