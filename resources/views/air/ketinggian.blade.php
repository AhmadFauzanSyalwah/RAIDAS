@extends('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Ketinggian Air',
    'ket' => 'Pemantauan ketinggian air, grafik 24 jam, dan tingkat penumpukan sampah',
])
@use('App\Support\Klasifikasi')

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="c" id="ketinggian">
        <div class="head">
            <h3>Ketinggian air</h3>
            <a class="btn d" href="{{ route('air.kekeruhan') }}">Lihat Kekeruhan Air</a>
        </div>

        <div class="val">
            <span data-bind="air">
                {{ Klasifikasi::angka($terbaru['air'] ?? null) }}
            </span>
            <small> cm</small>
        </div>

        <div class="s">
            Sensor ultrasonik AJ-SR04M
        </div>

        <div class="s">
            Status sensor:
            <span data-bind="status-sensor-air">
                {{ $terbaru['status_sensor_air'] ?? 'Belum tersedia' }}
            </span>
        </div>

        <div class="s">
            Status air:
            <span data-bind="status-air">
                {{ $terbaru['status_air'] ?? 'Belum tersedia' }}
            </span>
        </div>

        @include('partials.badge', [
            'label' => $terbaru['level_air'] ?? null,
            'bind' => 'level-air'
        ])
    </div>

    {{-- Grafik --}}
    <div class="c p" style="margin-top:16px">
        <h3>Grafik ketinggian dan kekeruhan air, 24 jam terakhir</h3>
        @include('partials.grafik', ['deret' => $deret])
    </div>

    {{-- Penumpukan Sampah --}}
    <div class="c" id="sampah" style="margin-top:16px">
        <h3>Tingkat penumpukan sampah</h3>

        <div class="val" data-bind="level-sampah-teks">
            {{ $terbaru['level_sampah'] ?? 'Belum dianalisis' }}
        </div>

        <div class="s" data-bind="objek-teks">
            @isset($terbaru['objek'])
                CNN mendeteksi {{ $terbaru['objek'] }} objek sampah.
            @else
                Hasil analisis CNN belum tersedia untuk pembacaan terakhir.
            @endisset
        </div>
    </div>
@endsection