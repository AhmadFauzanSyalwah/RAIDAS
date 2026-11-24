@extends('layouts.app', ['bagian' => 'beranda', 'judul' => 'Peringatan Dini', 'ket' => config('raidas.lokasi')])

@section('content')
    <div class="c">
        <h3>Peringatan dini</h3>
        <div class="s" style="margin-bottom:8px">Muncul saat kondisi Netral atau Bahaya, dan satu catatan saat kondisi kembali Aman.</div>
        @forelse ($peringatan as $a)
            @php
                $detail = [
                    'waktu' => $a['at']->translatedFormat('j M Y, H.i.s'),
                    'air' => \App\Support\Klasifikasi::angka($a['air']).' cm',
                    'keruh' => \App\Support\Klasifikasi::angka($a['keruh']).' NTU',
                    'sampah' => $a['level_sampah'] ?? 'Belum dianalisis',
                    'cahaya' => $a['cahaya'],
                    'status' => $a['status'],
                    'kelas' => \App\Support\Klasifikasi::kelasBadge($a['status']),
                    'gambar' => $a['gambar'],
                ];
            @endphp
            <div class="al">
                @include('partials.badge', ['label' => $a['status']])
                <div>
                    <b>{{ $a['keterangan'] }}</b>
                    <div class="s">{{ config('raidas.lokasi') }}, {{ $a['at']->translatedFormat('j M, H.i') }}</div>
                </div>
                <button class="btn d" type="button" data-detail="{{ json_encode($detail) }}">Cek Detail</button>
            </div>
        @empty
            <div class="empty"><b>Belum ada peringatan.</b>Peringatan tercatat otomatis ketika ketinggian air, kekeruhan, atau sampah melewati ambang Netral atau Bahaya.</div>
        @endforelse
    </div>

    <dialog class="md" id="rincian" aria-labelledby="rincian-judul">
        <h3 id="rincian-judul">Rincian Data Pemantauan</h3>
        <div class="cam"><img data-d="gambar" alt="Gambar saluran saat peringatan" hidden width="640" height="270"><span data-d="gambar-kosong">Tidak ada gambar untuk pembacaan ini.</span></div>
        <div class="mg">
            <div><small>Waktu Pengambilan</small><span data-d="waktu"></span></div>
            <div><small>Ketinggian Air</small><span data-d="air"></span></div>
            <div><small>Kekeruhan</small><span data-d="keruh"></span></div>
            <div><small>Kondisi Sampah</small><span data-d="sampah"></span></div>
            <div><small>Pencahayaan</small><span data-d="cahaya"></span></div>
            <div><small>Status Sistem</small><span class="bdg" data-d="status"></span></div>
        </div>
        <div class="x"><button class="btn d" type="button" data-tutup>Tutup Detail</button></div>
    </dialog>
@endsection
