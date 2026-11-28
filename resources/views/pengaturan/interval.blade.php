@extends('layouts.app', [
    'bagian' => 'pengaturan',
    'judul' => 'Interval Data',
    'ket' => 'Pengaturan interval pengambilan data otomatis perangkat IoT',
])

@section('content')
    <div class="c" id="interval">
        <div class="head">
            <h3>Interval pemantauan</h3>
            <a class="btn d" href="{{ route('pengaturan.pengguna') }}">Lihat Pengguna</a>
        </div>

        <div class="s">Seberapa sering perangkat mengambil data otomatis. Perangkat membaca nilai ini dari Firebase.</div>

        <div class="sw" style="margin-top:12px" role="group" aria-label="Interval pemantauan">
            <button type="button" data-interval="30" aria-pressed="false" disabled>30 menit</button>
            <button type="button" data-interval="60" aria-pressed="false" disabled>1 jam</button>
            <button type="button" data-interval="180" aria-pressed="false" disabled>3 jam</button>
        </div>

        <p class="s" data-interval-status role="status" style="margin-top:10px">Memuat pengaturan dari perangkat…</p>
    </div>
@endsection