@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Visual Terkini',
    'ket' => 'Gambar terkini saluran dan hasil analisis CNN'
])
@use('App\Support\Klasifikasi')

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
                <b data-bind="waktu">{{ isset($terbaru['at']) ? $terbaru['at']->translatedFormat('j M Y, H.i') : 'Belum ada data' }}</b>
            </p>
        </div>

        <div class="c">
            <h3>Hasil analisis CNN</h3>
            <div class="row"><span>Status kondisi</span>@include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])</div>
            <div class="row"><span>Objek sampah</span><b data-bind="objek">{{ $terbaru['objek'] ?? '–' }}</b></div>
            <div class="row"><span>Tingkat penumpukan</span><b data-bind="level-sampah-teks">{{ $terbaru['level_sampah'] ?? 'Belum dianalisis' }}</b></div>
            <div class="row"><span>Confidence rata-rata</span><b data-bind="confidence">{{ isset($terbaru['confidence']) ? number_format($terbaru['confidence'], 2, ',', '') : '–' }}</b></div>
            <div class="row"><span>Hasil deteksi</span><b data-bind="deteksi">{{ filled($terbaru['deteksi'] ?? null) ? $terbaru['deteksi'] : '–' }}</b></div>
        </div>
    </div>
@endsection