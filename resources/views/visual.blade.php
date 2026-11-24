@extends('layouts.app', ['bagian' => 'beranda', 'judul' => 'Visual Terkini', 'ket' => 'Kondisi saluran drainase '.config('raidas.lokasi')])

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])
    <div class="c" style="max-width:760px">
        @include('partials.kamera', ['t' => $terbaru, 'kelas' => 'big'])
        <div class="row" style="margin-top:14px"><span>Status kondisi</span>@include('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'])</div>
        <div class="row"><span>Sumber gambar</span><b>Kamera OV2640, {{ strtolower($terbaru['sumber'] ?? 'belum ada data') }}</b></div>
    </div>
@endsection
