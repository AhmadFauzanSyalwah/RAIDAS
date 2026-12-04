@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Penumpukan Sampah',
    'ket' => 'Deteksi dan klasifikasi penumpukan sampah dari tangkapan kamera melalui CNN',
])
@use('App\Support\Klasifikasi')

@php
    $kelasCnn = $terbaru['kelas'] ?? ($terbaru['status'] ?? null);
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : null;
    $kelasBadge = \App\Support\Klasifikasi::kelasBadge($kelasCnn);

    $probAngka = isset($terbaru['prob_berisiko']) && is_numeric($terbaru['prob_berisiko'])
        ? max(0, min(100, (float) $terbaru['prob_berisiko'] * (abs((float) $terbaru['prob_berisiko']) <= 1 ? 100 : 1)))
        : null;

    $tingkatTampil = $probAngka !== null
        ? number_format($probAngka, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence']) && is_numeric($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : null;

    $gambarTampil = $terbaru['gambar'] ?? ($terbaru['foto_url'] ?? null);
    if (! $gambarTampil && ! empty($terbaru['nama_file'] ?? null)) {
        $baseUrl = rtrim((string) config('app.fastapi_url', env('FASTAPI_URL', 'http://127.0.0.1:8000')), '/');
        $gambarTampil = $baseUrl . '/uploads/' . ltrim((string) $terbaru['nama_file'], '/');
    }

    $waktuCnn = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuCnn) && filled($waktuCnn)) {
        $waktuCnn = \Illuminate\Support\Carbon::parse($waktuCnn);
    }

    $statusLower = mb_strtolower((string) ($kelasCnn ?? ''));
    if (str_contains($statusLower, 'penuh') || str_contains($statusLower, 'db')) {
        $catatanKondisi = 'Penumpukan sampah terdeteksi pada tingkat tinggi. Saluran berpotensi tersumbat dan perlu segera dibersihkan.';
    } elseif (str_contains($statusLower, 'kotor') || str_contains($statusLower, 'berisiko') || str_contains($statusLower, 'wb')) {
        $catatanKondisi = 'Terdapat sampah di area saluran. Pantau perkembangan penumpukan agar tidak menghambat aliran air.';
    } elseif (str_contains($statusLower, 'bersih') || str_contains($statusLower, 'sf')) {
        $catatanKondisi = 'Kondisi visual saluran terpantau bersih tanpa penumpukan sampah berarti.';
    } else {
        $catatanKondisi = 'Menunggu hasil klasifikasi model CNN dari tangkapan kamera saluran.';
    }
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <style>
        .sampah-head-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .sampah-top-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 6px;
        }
        .sampah-meter {
            width: 100%;
            max-width: 420px;
            height: 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
            overflow: hidden;
            margin-top: 10px;
        }
        .sampah-meter > i {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #38bdf8, #ef4444);
            transition: width 240ms ease;
        }
        .sampah-img-wrap {
            margin-top: 16px;
            padding: 12px;
            border-radius: 14px;
            border: 1px solid var(--bd);
            background: rgba(15, 23, 42, 0.22);
            display: flex;
            justify-content: center;
        }
        .sampah-img-wrap img {
            max-width: 100%;
            max-height: 400px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 10px;
            display: block;
        }
        .sampah-note-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: rgba(148, 163, 184, 0.08);
            font-size: 13px;
            line-height: 1.5;
            color: var(--tx);
        }
        .sampah-note-box strong {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .sampah-modal[hidden] {
            display: none;
        }
        .sampah-modal {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .sampah-modal__backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.76);
            backdrop-filter: blur(3px);
        }
        .sampah-modal__box {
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
        .sampah-modal__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .sampah-modal__body img {
            display: block;
            width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.35);
        }
    </style>

    <div class="c" id="sampah">
        <div class="head">
            <h3>Penumpukan sampah (CNN)</h3>
            <div class="sampah-head-actions">
                @if (! empty($gambarTampil))
                    <button
                        type="button"
                        class="btn d"
                        data-buka-sampah
                        data-foto-url="{{ $gambarTampil }}"
                        data-foto-judul="Penumpukan Sampah — {{ $labelKelas ?? 'Tanpa Status' }}"
                        data-foto-waktu="{{ $waktuCnn ? $waktuCnn->translatedFormat('j M Y, H.i') : 'Belum ada data' }}"
                    >
                        Perbesar
                    </button>
                @endif
                <a class="btn d" href="{{ route('kamera') }}">Lihat Visual Terkini</a>
            </div>
        </div>

        <div class="sampah-top-summary">
            <div class="val" style="margin:0" data-bind="level-sampah-teks">
                {{ $tingkatTampil }}
            </div>

            @if ($labelKelas)
                <span class="bdg {{ $kelasBadge }}" data-bind="status">{{ $labelKelas }}</span>
            @else
                <span class="bdg nt" data-bind="status">Belum tersedia</span>
            @endif
        </div>

        @if ($probAngka !== null)
            <div class="sampah-meter" aria-hidden="true">
                <i style="width: {{ number_format($probAngka, 1, '.', '') }}%"></i>
            </div>
        @endif

        <div class="s" style="margin-top:10px" data-bind="objek-teks">
            @if ($labelKelas)
                Klasifikasi CNN: <b>{{ $labelKelas }}</b>
                @if ($confidenceTampil)
                    · Confidence: <b data-bind="confidence">{{ $confidenceTampil }}</b>
                @endif
                @if ($waktuCnn)
                    · Waktu: <b data-bind="waktu">{{ $waktuCnn->translatedFormat('j M Y, H.i') }}</b>
                @endif
            @else
                Hasil analisis CNN belum tersedia untuk pembacaan terakhir.
            @endif
        </div>

        @if (! empty($gambarTampil))
            <div class="sampah-img-wrap">
                <img
                    data-bind="gambar"
                    src="{{ $gambarTampil }}"
                    alt="Citra kamera untuk analisis penumpukan sampah CNN"
                >
            </div>
        @endif

        <div class="sampah-note-box">
            <strong>Catatan kondisi</strong>
            <span>{{ $catatanKondisi }}</span>
        </div>
    </div>

    {{-- MODAL PRATINJAU FOTO --}}
    <div id="modalSampah" class="sampah-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modalSampahJudul">
        <div class="sampah-modal__backdrop" data-tutup-sampah></div>
        <div class="sampah-modal__box">
            <div class="sampah-modal__head">
                <div>
                    <h4 id="modalSampahJudul" style="margin:0">Citra Kamera Saluran</h4>
                    <div id="modalSampahWaktu" class="s"></div>
                </div>
                <button type="button" class="btn d" data-tutup-sampah aria-label="Tutup pratinjau">Tutup</button>
            </div>
            <div class="sampah-modal__body">
                <img id="modalSampahImg" src="" alt="Pratinjau citra kamera saluran">
                <p id="modalSampahGagal" class="s" hidden style="margin-top:8px">
                    Gambar tidak dapat dimuat. Pastikan file gambar tersedia dan server aktif.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('modalSampah');
            const modalImg = document.getElementById('modalSampahImg');
            const modalJudul = document.getElementById('modalSampahJudul');
            const modalWaktu = document.getElementById('modalSampahWaktu');
            const modalGagal = document.getElementById('modalSampahGagal');

            const tutupModal = () => {
                if (!modal) return;
                modal.hidden = true;
                if (modalImg) modalImg.removeAttribute('src');
                if (modalGagal) modalGagal.hidden = true;
            };

            document.querySelectorAll('[data-buka-sampah]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!modal || !modalImg) return;
                    if (modalGagal) modalGagal.hidden = true;
                    if (modalJudul) modalJudul.textContent = btn.dataset.fotoJudul || 'Citra Kamera Saluran';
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

            document.querySelectorAll('[data-tutup-sampah]').forEach((el) => {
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