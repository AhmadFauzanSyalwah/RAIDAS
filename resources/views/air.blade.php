@extends('layouts.app', ['bagian' => 'air', 'judul' => 'Air', 'ket' => 'Ketinggian, kekeruhan, dan sampah'])
@use('App\Support\Klasifikasi')

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="g g2">
        {{-- Ketinggian Air --}}
        <div class="c" id="ketinggian">
            <h3>Ketinggian air</h3>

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

        {{-- Kekeruhan Air --}}
        <div class="c" id="kekeruhan">
            <h3>Kekeruhan air</h3>

            <div class="val">
                <span data-bind="nilai-adc">
                    {{ Klasifikasi::angka(isset($terbaru['nilai_adc']) ? (float) $terbaru['nilai_adc'] : null) }}
                </span>
                <small> ADC</small>
            </div>

            <div class="s">
                Tegangan ADC:
                {{ Klasifikasi::angka(isset($terbaru['tegangan_adc']) ? (float) $terbaru['tegangan_adc'] : null) }}
                V
            </div>

            <div class="s">
                Tegangan sensor:
                {{ Klasifikasi::angka(isset($terbaru['tegangan_sensor']) ? (float) $terbaru['tegangan_sensor'] : null) }}
                V
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-keruh">
                    {{ $terbaru['status_sensor_keruh'] ?? 'Belum tersedia' }}
                </span>
            </div>

            <div class="s">
                Nilai NTU belum tersedia karena sensor belum dikalibrasi.
            </div>
        </div>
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
                YOLO mendeteksi {{ $terbaru['objek'] }} objek sampah.
            @else
                Hasil analisis YOLO belum tersedia untuk pembacaan terakhir.
            @endisset
        </div>
    </div>
@endsection
