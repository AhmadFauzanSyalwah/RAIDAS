@extends('layouts.app', ['bagian' => 'kamera', 'judul' => 'Kamera', 'ket' => 'Visual saluran dan hasil YOLO'])
@use('App\Support\Klasifikasi')

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])
    <div class="g g2">
        <div class="c" id="visual-terkini">
            <h3>Gambar terkini saluran</h3>
            <div style="margin-top:10px">@include('partials.kamera', ['t' => $terbaru])</div>
            <div id="ambil-gambar">
                <button class="btn" type="button" data-aksi="ambil" style="margin-top:14px">Ambil Gambar Sekarang</button>
                <p class="s" data-ambil-status role="status" style="margin-top:8px"></p>
            </div>
        </div>
        <div class="c">
            <h3>Hasil analisis YOLO</h3>
            <div class="row"><span>Status kondisi</span>@include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])</div>
            <div class="row"><span>Objek sampah</span><b data-bind="objek">{{ $terbaru['objek'] ?? '–' }}</b></div>
            <div class="row"><span>Tingkat penumpukan</span><b data-bind="level-sampah-teks">{{ $terbaru['level_sampah'] ?? 'Belum dianalisis' }}</b></div>
            <div class="row"><span>Confidence rata-rata</span><b data-bind="confidence">{{ isset($terbaru['confidence']) ? number_format($terbaru['confidence'], 2, ',', '') : '–' }}</b></div>
            <div class="row"><span>Hasil deteksi</span><b data-bind="deteksi">{{ filled($terbaru['deteksi'] ?? null) ? $terbaru['deteksi'] : '–' }}</b></div>
        </div>
    </div>
@endsection
