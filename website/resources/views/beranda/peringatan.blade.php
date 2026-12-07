@extends('layouts.app', ['bagian' => 'beranda', 'judul' => 'Peringatan Dini', 'ket' => config('raidas.lokasi')])

@section('content')
    <style>
        .peringatan-wrap .bdg--lg {
            font-size: 15.5px !important;
            font-weight: 700 !important;
            padding: 6px 16px !important;
            border-radius: 999px;
            letter-spacing: 0.01em;
        }
        .peringatan-wrap .btn--lg {
            font-size: 15px !important;
            font-weight: 600 !important;
            padding: 10px 20px !important;
            border-radius: 10px;
            min-height: 40px;
            white-space: nowrap;
        }
        .peringatan-wrap .al {
            align-items: center;
            gap: 12px;
        }
    </style>

    <div class="c peringatan-wrap">
        <h3>Peringatan dini</h3>
        <div class="s" style="margin-bottom:12px">Catatan saat kondisi Netral, Bahaya, atau kembali Aman.</div>

        @forelse ($peringatan as $a)
            @php
                $kelasCnn = $a['kelas'] ?? null;
                $probCnn = isset($a['prob_berisiko'])
                    ? number_format((float) $a['prob_berisiko'] * 100, 1, ',', '') . '%'
                    : null;
                $confCnn = isset($a['confidence'])
                    ? number_format((float) $a['confidence'] * (abs((float) $a['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
                    : null;

                if (filled($kelasCnn)) {
                    $sampahDetail = strtoupper((string) $kelasCnn)
                        . ($probCnn ? " ({$probCnn})" : '')
                        . ($confCnn ? " · Conf: {$confCnn}" : '');
                } else {
                    $sampahDetail = $a['level_sampah'] ?? 'Belum dianalisis';
                }

                $gambarDetail = $a['gambar'] ?? ($a['foto_url'] ?? null);
                if (! $gambarDetail && ! empty($a['nama_file'] ?? null)) {
                    $baseUrl = rtrim((string) config('app.fastapi_url', env('FASTAPI_URL', 'http://127.0.0.1:8000')), '/');
                    $gambarDetail = $baseUrl . '/uploads/' . ltrim((string) $a['nama_file'], '/');
                }

                $waktuPeringatan = $a['at'] ?? ($a['waktu_prediksi'] ?? null);
                if (is_string($waktuPeringatan) && filled($waktuPeringatan)) {
                    $waktuPeringatan = \Illuminate\Support\Carbon::parse($waktuPeringatan);
                }

                $rawAir = $a['air'] ?? null;
                $angkaAir = ($rawAir !== null && $rawAir !== '' && is_numeric($rawAir))
                    ? \App\Support\Klasifikasi::angka($rawAir)
                    : '0';

                $rawKeruh = $a['keruh'] ?? ($a['nilai_adc'] ?? ($a['adc'] ?? null));
                $angkaKeruh = ($rawKeruh !== null && $rawKeruh !== '' && is_numeric($rawKeruh))
                    ? \App\Support\Klasifikasi::angka($rawKeruh)
                    : '0';

                $statusPeringatan = $a['status'] ?? 'Aman';

                $detail = [
                    'waktu' => $waktuPeringatan ? $waktuPeringatan->translatedFormat('j M Y, H.i.s') : '–',
                    'air' => $angkaAir . ' cm',
                    'keruh' => $angkaKeruh . ' NTU/ADC',
                    'sampah' => $sampahDetail,
                    'cahaya' => $a['cahaya'] ?? '–',
                    'status' => $statusPeringatan,
                    'kelas' => \App\Support\Klasifikasi::kelasBadge($statusPeringatan),
                    'gambar' => $gambarDetail,
                ];
            @endphp
            <div class="al">
                <span class="bdg {{ \App\Support\Klasifikasi::kelasBadge($statusPeringatan) }} bdg--lg">
                    {{ $statusPeringatan }}
                </span>
                <div>
                    <b>{{ $a['keterangan'] ?? 'Peringatan kondisi saluran' }}</b>
                    <div class="s">{{ config('raidas.lokasi') }}, {{ $waktuPeringatan ? $waktuPeringatan->translatedFormat('j M, H.i') : '–' }}</div>
                </div>
                <button class="btn d btn--lg" type="button" data-detail="{{ json_encode($detail) }}">Cek Detail</button>
            </div>
        @empty
            <div class="empty">
                <b>Belum ada peringatan.</b>
                Peringatan tercatat otomatis saat kondisi melewati ambang Netral atau Bahaya.
            </div>
        @endforelse
    </div>

    <dialog class="md" id="rincian" aria-labelledby="rincian-judul">
        <h3 id="rincian-judul">Rincian Data Pemantauan</h3>
        <div class="cam">
            <img data-d="gambar" alt="Gambar saluran saat peringatan" hidden width="640" height="270">
            <span data-d="gambar-kosong">Tidak ada gambar untuk pembacaan ini.</span>
        </div>
        <div class="mg">
            <div><small>Waktu Pengambilan</small><span data-d="waktu"></span></div>
            <div><small>Ketinggian Air</small><span data-d="air"></span></div>
            <div><small>Kekeruhan</small><span data-d="keruh"></span></div>
            <div><small>Kondisi Sampah</small><span data-d="sampah"></span></div>
            <div><small>Pencahayaan</small><span data-d="cahaya"></span></div>
            <div><small>Status Sistem</small><span class="bdg bdg--lg" data-d="status"></span></div>
        </div>
        <div class="x"><button class="btn d" type="button" data-tutup>Tutup Detail</button></div>
    </dialog>
@endsection