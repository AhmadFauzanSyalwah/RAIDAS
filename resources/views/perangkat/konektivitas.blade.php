@extends('layouts.app', [
    'bagian' => 'perangkat',
    'judul' => 'Konektivitas',
    'ket' => 'Status koneksi sinkronisasi dan penerimaan data perangkat IoT'
])

@section('content')
    <div class="c" id="konektivitas">
        <div class="head">
            <h3>Konektivitas</h3>
            <a class="btn d" href="{{ route('perangkat') }}">Lihat Status Perangkat</a>
        </div>

        <div class="row">
            <span>Koneksi browser ke Firebase</span>
            <b data-bind="koneksi">Memeriksa…</b>
        </div>

        <div class="row">
            <span>Data terakhir diterima server</span>
            <b>{{ isset($terbaru['diterima']) ? $terbaru['diterima']->translatedFormat('j M Y, H.i') : 'Belum ada data' }}</b>
        </div>

        <div class="row">
            <span>Jumlah perangkat terdaftar</span>
            <b>{{ $perangkat->count() }} perangkat</b>
        </div>

        <p class="note">
            Status perangkat berubah menjadi Tidak aktif bila tidak ada data selama 2,5 kali interval pemantauan.
        </p>
    </div>
@endsection