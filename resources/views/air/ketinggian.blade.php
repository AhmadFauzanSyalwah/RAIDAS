@extends('layouts.app', [
    'bagian' => 'air',
    'judul' => 'Ketinggian Air',
    'ket' => 'Pemantauan ketinggian permukaan air saluran'
])
@use('App\Support\Klasifikasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ketinggian-air.css') }}">
@endpush

@section('content')
    <div class="ketinggian-air-page">
        @include('partials.kosong', ['ada' => $terbaru])

        <div class="g g2">
            {{-- Kartu Utama Ketinggian Air --}}
            <div class="c" id="ketinggian">
                <div class="head">
                    <h3>Ketinggian air</h3>
                    @include('partials.badge', [
                        'label' => $terbaru['level_air'] ?? null,
                        'bind' => 'level-air'
                    ])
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

                <div class="stack" style="margin-top: 12px;">
                    <div class="row">
                        <span class="s">Status sensor</span>
                        <b data-bind="status-sensor-air">
                            {{ $terbaru['status_sensor_air'] ?? 'Belum tersedia' }}
                        </b>
                    </div>

                    <div class="row">
                        <span class="s">Status air</span>
                        <b data-bind="status-air">
                            {{ $terbaru['status_air'] ?? 'Belum tersedia' }}
                        </b>
                    </div>
                </div>
            </div>

            {{-- Ringkasan Kondisi Ketinggian --}}
            <div class="c p" id="ringkasan-ketinggian">
                <h3>Ringkasan pemantauan</h3>
                <p class="s">Informasi bacaan terakhir dari perangkat lapangan</p>

                <div class="stack" style="margin-top: 12px;">
                    <div class="row">
                        <span class="s">Level ketinggian</span>
                        <b data-bind="level-air">
                            {{ $terbaru['level_air'] ?? 'Belum tersedia' }}
                        </b>
                    </div>

                    <div class="row">
                        <span class="s">Waktu pembaruan</span>
                        <b data-bind="waktu-air">
                            {{ $terbaru['waktu'] ?? ($terbaru['updated_at'] ?? 'Belum tersedia') }}
                        </b>
                    </div>

                    <div class="row">
                        <span class="s">Perangkat sensor</span>
                        <b>AJ-SR04M (Ultrasonik)</b>
                    </div>
                </div>
            </div>
        </div>

        {{-- Grafik Ketinggian Air --}}
        <div class="c p grafik-ketinggian" style="margin-top: 16px;">
            <h3>Grafik ketinggian air, 24 jam terakhir</h3>
            @include('partials.grafik', [
                'deret' => $deret,
                'metrik' => 'air'
            ])
        </div>
    </div>
@endsection