@extends('layouts.app', [
    'bagian' => 'beranda',
    'judul' => 'Pratinjau Visual',
    'ket' => 'Kondisi saluran drainase ' . (config('raidas.lokasi') ?? '')
])
@use('App\Support\Klasifikasi')

@php
    $dataTerbaru = is_array($terbaru ?? null) ? $terbaru : [];
    $dataDeret = $deret ?? collect();

    $kelasCnn = $dataTerbaru['kelas'] ?? null;
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : null;

    $tingkatTampil = (isset($dataTerbaru['prob_berisiko']) && is_numeric($dataTerbaru['prob_berisiko']))
        ? number_format((float) $dataTerbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : ($dataTerbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = (isset($dataTerbaru['confidence']) && is_numeric($dataTerbaru['confidence']))
        ? number_format((float) $dataTerbaru['confidence'] * (abs((float) $dataTerbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $badgeSampah = $labelKelas ?? ($dataTerbaru['level_sampah'] ?? null);
    $statusAsli = $dataTerbaru['status'] ?? null;
    $levelKeruh = $dataTerbaru['level_keruh'] ?? null;
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $dataTerbaru ?: null])
    <div class="g g2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));align-items:stretch;gap:14px">
        <div class="stack" style="gap:14px">
            <div class="c p" style="border-radius:12px">
                <h3>Ketinggian dan kekeruhan air, 24 jam terakhir</h3>
                @include('partials.grafik', ['deret' => $dataDeret])
            </div>
            <div class="c p" style="flex:1;border-radius:12px">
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
                <div class="row">
                    <span>Ketinggian air</span>
                    <b><span data-bind="air">{{ Klasifikasi::angka($dataTerbaru['air'] ?? null) }}</span> cm</b>
                </div>
                <div class="row">
                    <span>Kekeruhan air</span>
                    <b>
                        <span data-bind="keruh">{{ Klasifikasi::angka($dataTerbaru['keruh'] ?? null) }}</span> NTU
                        @if (filled($levelKeruh))
                            (<span data-bind="level-keruh-teks">{{ $levelKeruh }}</span>)
                        @else
                            <span data-bind="level-keruh-teks"></span>
                        @endif
                    </b>
                </div>
                <div class="row">
                    <span>Pencahayaan</span>
                    <b data-bind="cahaya">{{ $dataTerbaru['cahaya'] ?? '–' }}</b>
                </div>
            </div>
        </div>
        <div class="c p" style="display:flex;flex-direction:column;justify-content:space-between;border-radius:12px">
            <div>
                <div class="head">
                    <h3>Gambar kondisi saluran (terbaru)</h3>
                    @if (filled($statusAsli))
                        @include('partials.badge', ['label' => $statusAsli, 'bind' => 'status'])
                    @endif
                </div>
                @include('partials.kamera', ['t' => $dataTerbaru])
            </div>
            <div class="mini" style="margin-top:12px">
                <div>
                    <div class="s">Status kondisi</div>
                    @if (filled($statusAsli))
                        @include('partials.badge', ['label' => $statusAsli, 'bind' => 'status'])
                    @else
                        <span class="s">Belum ada status</span>
                    @endif
                </div>
                <div>
                    <div class="s">Confidence CNN</div>
                    <b style="font-size:13px" data-bind="confidence">{{ $confidenceTampil }}</b>
                </div>
                <div>
                    <div class="s">Prediksi CNN</div>
                    @include('partials.badge', ['label' => $badgeSampah, 'bind' => 'level-sampah'])
                </div>
            </div>
        </div>
    </div>
@endsection