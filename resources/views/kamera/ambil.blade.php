@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Ambil Gambar',
    'ket' => 'Pengambilan gambar langsung saluran drainase ' . config('raidas.lokasi')
])
@use('App\Support\Klasifikasi')

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="hero">
        <div>
            <div class="s">Pengambilan gambar langsung</div>
            <div class="big" data-bind="level-sampah-teks">{{ $terbaru['level_sampah'] ?? 'Belum dianalisis' }}</div>
            <p>Picu kamera untuk mengambil gambar kondisi saluran terkini tanpa menunggu jadwal berkala.</p>
        </div>

        <div class="box">
            <div class="s">Pembaruan terakhir</div>
            <b class="m" style="font-size:20px" data-bind="waktu">
                {{ isset($terbaru['at']) ? $terbaru['at']->translatedFormat('j M Y, H.i') : 'Belum ada data' }}
            </b>
            <div class="s" style="margin-top:6px">
                Status kondisi: @include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])
            </div>
            <button class="btn" type="button" data-aksi="ambil" style="margin-top:12px">
                Ambil Gambar Sekarang
            </button>
            <p class="s" data-ambil-status role="status" style="margin-top:8px"></p>
        </div>
    </div>

    <div class="g g2">
        <div class="c">
            <div class="head">
                <h3>Pratinjau gambar saluran</h3>
                <a class="btn d" href="{{ route('kamera') }}">Lihat Visual Terkini</a>
            </div>
            <div style="margin-top:10px">@include('partials.kamera', ['t' => $terbaru])</div>
        </div>

        <div class="c">
            <h3>Ringkasan hasil deteksi</h3>
            <div class="row"><span>Objek sampah</span><b data-bind="objek">{{ $terbaru['objek'] ?? '–' }}</b></div>
            <div class="row"><span>Confidence rata-rata</span><b data-bind="confidence">{{ isset($terbaru['confidence']) ? number_format($terbaru['confidence'], 2, ',', '') : '–' }}</b></div>
            <div class="row"><span>Hasil deteksi</span><b data-bind="deteksi">{{ filled($terbaru['deteksi'] ?? null) ? $terbaru['deteksi'] : '–' }}</b></div>
        </div>
    </div>
@endsection