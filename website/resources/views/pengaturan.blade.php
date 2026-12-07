@extends('layouts.app', ['bagian' => 'pengaturan', 'judul' => 'Pengaturan', 'ket' => 'Pengaturan sistem'])

@section('content')
    <div class="g g2">
        <div class="c" id="interval">
            <h3>Interval pemantauan</h3>
            <div class="s">Seberapa sering perangkat mengambil data otomatis. Perangkat membaca nilai ini dari Firebase.</div>
            <div class="sw" style="margin-top:12px" role="group" aria-label="Interval pemantauan">
                <button type="button" data-interval="0.08333333333333333" data-interval-detik="5" aria-pressed="false" disabled>5 detik</button>
                <button type="button" data-interval="30" aria-pressed="false" disabled>30 menit</button>
                <button type="button" data-interval="60" aria-pressed="false" disabled>1 jam</button>
                <button type="button" data-interval="120" aria-pressed="false" disabled>2 jam</button>
            </div>
            <p class="s" data-interval-status role="status" style="margin-top:10px">Memuat pengaturan dari perangkat…</p>
        </div>
        <div class="c" id="pengguna">
            <h3>Akun operator</h3>
            <div class="s">Hanya satu peran: Operator RAIDAS.</div>
            <div class="row"><span>Nama</span><b>{{ auth()->user()->nama_operator }}</b></div>
            <div class="row"><span>Nama pengguna</span><b>{{ auth()->user()->username }}</b></div>
            <div class="row"><span>Tema</span><b><button class="btn d" type="button" data-ganti-tema>Ganti tema</button></b></div>
            <div class="row"><span>Sesi</span><b><form method="post" action="{{ route('logout') }}">@csrf<button class="btn d" type="submit">Keluar</button></form></b></div>
        </div>
    </div>
@endsection