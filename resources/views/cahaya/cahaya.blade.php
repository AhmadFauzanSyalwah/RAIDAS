@extends('layouts.app', ['bagian' => 'cahaya', 'judul' => 'Cahaya', 'ket' => 'Terang atau gelap dan kontrol LED'])
@use('App\Support\Klasifikasi')

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])
    <div class="g g2">
        <div class="c">
            <h3>Kondisi pencahayaan</h3>
            <div class="val" data-bind="cahaya">{{ $terbaru['cahaya'] ?? '–' }}</div>
            <div class="s">Sensor BH1750 membaca <span data-bind="lux">{{ Klasifikasi::angka($terbaru['lux'] ?? null) }}</span> lux. Dianggap gelap di bawah {{ config('raidas.ambang.gelap_lux') }} lux.</div>
        </div>
        <div class="c">
            <h3>Lampu LED 3W</h3>
            <div class="val" data-bind="led">–</div>
            <div class="s" data-bind="led-ket">Status LED dibaca langsung dari perangkat lewat Firebase.</div>
        </div>
    </div>
    <div class="c" style="margin-top:16px">
        <h3>Alur pengendalian pencahayaan</h3>
        <ol class="steps">
            <li>Sensor membaca cahaya.</li>
            <li>Sistem menentukan terang atau gelap.</li>
            <li>Jika gelap, LED menyala.</li>
            <li>Kamera mengambil gambar.</li>
            <li>LED mati.</li>
        </ol>
    </div>
@endsection
