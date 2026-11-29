@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Visual Terkini',
    'ket' => 'Gambar terkini saluran dan hasil analisis CNN'
])
@use('App\Support\Klasifikasi')

@php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil);
    }

    $statusTampil = $terbaru['status'] ?? ($terbaru['kelas'] ?? null);

    $tingkatTampil = isset($terbaru['prob_berisiko'])
        ? number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'], 2, ',', '')
        : '–';

    $deteksiTampil = filled($terbaru['deteksi'] ?? null)
        ? $terbaru['deteksi']
        : (filled($terbaru['kelas'] ?? null) ? strtoupper($terbaru['kelas']) : '–');
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="g g2">
        <div class="c">
            <div class="head">
                <h3>Gambar terkini saluran</h3>
                <a class="btn d" href="{{ route('kamera.ambil') }}">Ambil Gambar</a>
            </div>
            <div style="margin-top:10px">@include('partials.kamera', ['t' => $terbaru])</div>
            <p class="note">
                Waktu pengambilan:
                <b data-bind="waktu">{{ $waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data' }}</b>
            </p>
        </div>

        <div class="c">
            <h3>Hasil analisis CNN</h3>
            <div class="row"><span>Status kondisi</span>@include('partials.badge', ['label' => $statusTampil, 'bind' => 'status'])</div>
            <div class="row"><span>Tingkat penumpukan</span><b data-bind="level-sampah-teks">{{ $tingkatTampil }}</b></div>
            <div class="row"><span>Confidence rata-rata</span><b data-bind="confidence">{{ $confidenceTampil }}</b></div>
            <div class="row"><span>Hasil deteksi</span><b data-bind="deteksi">{{ $deteksiTampil }}</b></div>
        </div>
    </div>
@endsection