@extends('layouts.app', [
    'bagian' => 'pengaturan',
    'judul' => 'Pengguna',
    'ket' => 'Informasi akun operator dan preferensi tampilan',
])

@section('content')
    <div class="c" id="pengguna">
        <div class="head">
            <h3>Akun operator</h3>
            <a class="btn d" href="{{ route('pengaturan') }}">Lihat Interval Data</a>
        </div>

        <div class="s">Hanya satu peran: Operator RAIDAS.</div>

        <div class="row"><span>Nama</span><b>{{ auth()->user()->nama_operator }}</b></div>
        <div class="row"><span>Nama pengguna</span><b>{{ auth()->user()->username }}</b></div>
        <div class="row"><span>Tema</span><b><button class="btn d" type="button" data-ganti-tema>Ganti tema</button></b></div>
        <div class="row"><span>Sesi</span><b><form method="post" action="{{ route('logout') }}">@csrf<button class="btn d" type="submit">Keluar</button></form></b></div>
    </div>
@endsection