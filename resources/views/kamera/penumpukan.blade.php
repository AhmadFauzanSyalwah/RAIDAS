@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Penumpukan Sampah',
    'ket' => 'Deteksi dan klasifikasi penumpukan sampah dari tangkapan kamera melalui CNN',
])

@php
    $kelasCnn = $terbaru['kelas'] ?? ($terbaru['status'] ?? null);
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : null;

    $tingkatTampil = isset($terbaru['prob_berisiko'])
        ? number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence'])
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
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="c" id="sampah">
        <div class="head">
            <h3>Penumpukan sampah (CNN)</h3>
            <a class="btn d" href="{{ route('kamera') }}">Lihat Visual Terkini</a>
        </div>

        <div class="val" data-bind="level-sampah-teks">
            {{ $tingkatTampil }}
        </div>

        <div class="s" data-bind="objek-teks">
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
            <div style="margin-top:14px">
                <img
                    data-bind="gambar"
                    src="{{ $gambarTampil }}"
                    alt="Citra kamera untuk analisis penumpukan sampah CNN"
                    style="max-width:100%;border-radius:10px;display:block"
                >
            </div>
        @endif
    </div>
@endsection