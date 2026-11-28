@extends('layouts.app', [
    'bagian' => 'perangkat',
    'judul' => 'Status Perangkat',
    'ket' => 'Status perangkat keras IoT prototipe RAIDAS'
])

@section('content')
    <div class="g g3" id="status">
        @forelse ($perangkat as $d)
            <div class="c">
                <h3>{{ $d->nama_perangkat }}</h3>
                <div class="s">{{ config('raidas.fungsi_perangkat.'.$d->jenis_perangkat, $d->jenis_perangkat) }}</div>
                <div style="margin-top:10px">@include('partials.badge', ['label' => $d->status_perangkat])</div>
            </div>
        @empty
            <div class="empty">
                <b>Belum ada perangkat terdaftar.</b>
                Jalankan <code>php artisan db:seed</code> untuk mengisi daftar perangkat prototipe.
            </div>
        @endforelse
    </div>

    <div class="c" style="margin-top:16px">
        <div class="head">
            <h3>Pantau konektivitas</h3>
            <a class="btn d" href="{{ route('perangkat.konektivitas') }}">Lihat Konektivitas</a>
        </div>
        <p class="s">
            Periksa status koneksi browser ke Firebase serta waktu penerimaan data terakhir di server.
        </p>
    </div>
@endsection