@extends('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Kekeruhan Air',
    'ket' => 'Pemantauan tingkat kekeruhan air dan pembacaan ADC sensor',
])
@use('App\Support\Klasifikasi')

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="c" id="kekeruhan">
        <div class="head">
            <h3>Kekeruhan air</h3>
            <a class="btn d" href="{{ route('air') }}">Lihat Ketinggian Air</a>
        </div>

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
@endsection