@extends('layouts.app', ['bagian' => 'beranda', 'judul' => 'Pratinjau Visual', 'ket' => 'Kondisi saluran drainase '.config('raidas.lokasi')])
@use('App\Support\Klasifikasi')

@php
    $kelasCnn = $terbaru['kelas'] ?? null;
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : null;

    $tingkatTampil = isset($terbaru['prob_berisiko'])
        ? number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $badgeSampah = $labelKelas ?? ($terbaru['level_sampah'] ?? null);
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])
    <div class="g g2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));align-items:start">
        <div class="stack">
            <div class="c p">
                <h3>Ketinggian dan kekeruhan air, 24 jam terakhir</h3>
                @include('partials.grafik', ['deret' => $deret])
            </div>
            <div class="c p">
                <h3>Tingkat penumpukan sampah</h3>
                <div class="val" data-bind="level-sampah-teks">{{ $tingkatTampil }}</div>
                <div class="s">
                    <span data-bind="objek-teks">
                        @if ($labelKelas)
                            Klasifikasi CNN: <b>{{ $labelKelas }}</b> · Confidence: <b data-bind="confidence">{{ $confidenceTampil }}</b>
                        @else
                            Hasil analisis CNN belum tersedia.
                        @endif
                    </span>
                </div>
                <div class="row"><span>Ketinggian air</span><b><span data-bind="air">{{ Klasifikasi::angka($terbaru['air'] ?? null) }}</span> cm</b></div>
                <div class="row"><span>Kekeruhan air</span><b><span data-bind="keruh">{{ Klasifikasi::angka($terbaru['keruh'] ?? null) }}</span> NTU (<span data-bind="level-keruh-teks">{{ $terbaru['level_keruh'] ?? '–' }}</span>)</b></div>
                <div class="row"><span>Pencahayaan</span><b data-bind="cahaya">{{ $terbaru['cahaya'] ?? '–' }}</b></div>
            </div>
        </div>
        <div class="c p">
            <div class="head">
                <h3>Gambar kondisi saluran (terbaru)</h3>
                @include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])
            </div>
            @include('partials.kamera', ['t' => $terbaru])
            <div class="mini" style="margin-top:12px">
                <div><div class="s">Status kondisi</div>@include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])</div>
                <div><div class="s">Confidence CNN</div><b style="font-size:13px" data-bind="confidence">{{ $confidenceTampil }}</b></div>
                <div><div class="s">Prediksi CNN</div>@include('partials.badge', ['label' => $badgeSampah, 'bind' => 'level-sampah'])</div>
            </div>
        </div>
    </div>
@endsection