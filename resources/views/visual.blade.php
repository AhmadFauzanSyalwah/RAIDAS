@extends('layouts.app', ['bagian' => 'beranda', 'judul' => 'Visual Terkini', 'ket' => 'Kondisi saluran drainase '.config('raidas.lokasi')])

@php
    $kelasCnn = $terbaru['kelas'] ?? null;
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : '–';

    $probTampil = isset($terbaru['prob_berisiko'])
        ? number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : '–';

    $confidenceTampil = isset($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $waktuCnn = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuCnn) && filled($waktuCnn)) {
        $waktuCnn = \Illuminate\Support\Carbon::parse($waktuCnn);
    }

    $sumberTampil = filled($terbaru['sumber'] ?? null)
        ? 'Kamera OV2640, ' . strtolower((string) $terbaru['sumber'])
        : (filled($terbaru['device_id'] ?? null) ? (string) $terbaru['device_id'] : 'Kamera OV2640, belum ada data');
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])
    <div class="c" style="max-width:760px">
        @include('partials.kamera', ['t' => $terbaru, 'kelas' => 'big'])
        <div class="row" style="margin-top:14px"><span>Status kondisi</span>@include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])</div>
        <div class="row"><span>Kelas CNN</span><b data-bind="deteksi">{{ $labelKelas }}</b></div>
        <div class="row"><span>Probabilitas berisiko</span><b data-bind="level-sampah-teks">{{ $probTampil }}</b></div>
        <div class="row"><span>Confidence CNN</span><b data-bind="confidence">{{ $confidenceTampil }}</b></div>
        <div class="row"><span>Waktu prediksi</span><b data-bind="waktu">{{ $waktuCnn ? $waktuCnn->translatedFormat('j M Y, H.i') : 'Belum ada data' }}</b></div>
        <div class="row"><span>Sumber gambar</span><b>{{ $sumberTampil }}</b></div>
    </div>
@endsection