@extends('layouts.app', ['bagian' => 'perangkat', 'judul' => 'Perangkat', 'ket' => 'Status perangkat IoT prototipe'])

@section('content')
    <div class="g g3" id="status">
        @forelse ($perangkat as $d)
            <div class="c">
                <h3>{{ $d->nama_perangkat }}</h3>
                <div class="s">{{ config('raidas.fungsi_perangkat.'.$d->jenis_perangkat, $d->jenis_perangkat) }}</div>
                <div style="margin-top:10px">@include('partials.badge', ['label' => $d->status_perangkat])</div>
            </div>
        @empty
            <div class="empty"><b>Belum ada perangkat terdaftar.</b>Jalankan <code>php artisan db:seed</code> untuk mengisi daftar perangkat prototipe.</div>
        @endforelse
    </div>
    <div class="c" id="konektivitas" style="margin-top:16px">
        <h3>Konektivitas</h3>
        <div class="row"><span>Koneksi browser ke Firebase</span><b data-bind="koneksi">Memeriksa…</b></div>
        <div class="row"><span>Data terakhir diterima server</span><b>{{ isset($terbaru['diterima']) ? $terbaru['diterima']->translatedFormat('j M Y, H.i') : 'Belum ada data' }}</b></div>
        <p class="note">Status perangkat berubah menjadi Tidak aktif bila tidak ada data selama 2,5 kali interval pemantauan.</p>
    </div>
@endsection
