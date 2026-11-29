@extends('layouts.app', [
    'bagian' => 'beranda',
    'judul' => 'Beranda',
    'ket' => 'Kondisi saluran drainase ' . config('raidas.lokasi')
])

@php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil);
    }

    $kelasCnn = $terbaru['kelas'] ?? null;
    $sampahTampil = filled($kelasCnn)
        ? strtoupper((string) $kelasCnn) . (isset($terbaru['prob_berisiko']) ? ' (' . number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%)' : '')
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceCnn = isset($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : null;
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="hero">
        <div>
            <div class="s">Status kondisi saluran</div>

            <div class="big" data-bind="status-teks">
                {{ $terbaru['status'] ?? 'Belum tersedia' }}
            </div>

            <p>
                Kondisi saluran drainase {{ config('raidas.lokasi') }}
            </p>
        </div>

        <div class="box">
            <div class="s">Pembaruan terakhir</div>

            <b class="m" style="font-size:20px" data-bind="waktu">
                {{ $waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data' }}
            </b>

            <div class="bar" aria-hidden="true">
                <i data-bind="progres"></i>
            </div>

            <div class="s" data-bind="hitung">
                Menunggu data pertama dari perangkat.
            </div>

            <button
                class="btn"
                type="button"
                data-aksi="ambil"
                style="margin-top:10px"
            >
                Ambil Data Sekarang
            </button>

            <p
                class="s"
                data-ambil-status
                role="status"
                style="margin-top:8px"
            ></p>
        </div>
    </div>

    <div class="g g3" style="margin-bottom:16px">

        {{-- KETINGGIAN AIR --}}
        <div class="c">
            <h3>Ketinggian air</h3>

            <div class="val">
                <span data-bind="air">
                    {{ \App\Support\Klasifikasi::angka($terbaru['air'] ?? null) }}
                </span>
                <small> cm</small>
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-air">
                    {{ $terbaru['status_sensor_air'] ?? 'Belum tersedia' }}
                </span>
            </div>

            @include('partials.badge', [
                'label' => $terbaru['level_air'] ?? null,
                'bind' => 'level-air'
            ])
        </div>

        {{-- KEKERUHAN AIR --}}
        <div class="c">
            <h3>Nilai sensor kekeruhan</h3>

            <div class="val">
                <span data-bind="keruh">
                    {{ \App\Support\Klasifikasi::angka($terbaru['nilai_adc'] ?? null) }}
                </span>
                <small> ADC</small>
            </div>

            <div class="s">
                Tegangan ADC:
                <span data-bind="tegangan-adc">
                    {{ \App\Support\Klasifikasi::angka($terbaru['tegangan_adc'] ?? null) }}
                </span>
                V
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-keruh">
                    {{ $terbaru['status_sensor_keruh'] ?? 'Belum tersedia' }}
                </span>
            </div>

            <div class="s">
                Kategori NTU belum tersedia karena sensor belum dikalibrasi.
            </div>
        </div>

        {{-- SAMPAH DAN PENCAHAYAAN --}}
        <div class="c">
            <h3>Penumpukan sampah</h3>

            <div class="val" data-bind="level-sampah-teks">
                {{ $sampahTampil }}
            </div>

            @if ($confidenceCnn)
                <div class="s">
                    Confidence CNN: <b data-bind="confidence">{{ $confidenceCnn }}</b>
                </div>
            @endif

            <span class="bdg nt">
                Cahaya:
                <span data-bind="cahaya">
                    {{ $terbaru['cahaya'] ?? '–' }}
                </span>
            </span>

            <div class="s" style="margin-top:10px">
                Status lampu:
                <span data-bind="status-lampu">
                    {{ $terbaru['status_lampu'] ?? 'Belum tersedia' }}
                </span>
            </div>
        </div>
    </div>

    {{-- RIWAYAT AKTIVITAS --}}
    <div class="c">
        <div class="head">
            <h3>Riwayat aktivitas</h3>

            <a class="btn d" href="{{ route('database') }}">
                Lihat Selengkapnya
            </a>
        </div>

        @include('partials.tabel-riwayat', [
            'baris' => $riwayat,
            'live' => 6
        ])
    </div>
@endsection