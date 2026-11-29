@extends('layouts.app', [
    'bagian' => 'database',
    'judul' => 'Riwayat Pemantauan',
    'ket' => 'Catatan data sensor, analisis CNN, dan waktu pencatatan saluran drainase'
])

@section('content')
    <div class="c" id="riwayat">
        <div class="head">
            <h3>Riwayat pemantauan</h3>
            <div class="sw" role="group" aria-label="Filter sumber data">Sumber:
                @foreach ([
                    null => 'Semua',
                    'Otomatis' => 'Otomatis',
                    'Langsung' => 'Langsung',
                    'kamera_esp32-01' => 'Kamera CNN',
                ] as $nilai => $label)
                    <a
                        href="{{ route('database', array_filter(['q' => $cari, 'sumber' => $nilai ?: null])) }}"
                        @if (($sumber ?: null) === ($nilai ?: null)) aria-current="true" @endif
                    >{{ $label }}</a>
                @endforeach
            </div>
        </div>

        @if ($cari !== '')
            <p class="note" role="status" style="margin:0 0 8px">
                Hasil untuk "{{ $cari }}".
                <a href="{{ route('database', array_filter(['sumber' => $sumber])) }}">Hapus pencarian</a>
            </p>
        @endif

        @include('partials.tabel-riwayat', [
            'baris' => $riwayat,
            'kosongPesan' => ($cari !== '' || $sumber)
                ? 'Tidak ada pembacaan yang cocok dengan filter ini. Hapus pencarian atau pilih sumber Semua.'
                : 'Belum ada riwayat pemantauan yang tersimpan.'
        ])

        <div class="pager">
            <span>
                Halaman {{ $riwayat->currentPage() }} dari {{ max($riwayat->lastPage(), 1) }},
                {{ $riwayat->total() }} pembacaan
            </span>
            <span class="sw">
                @if ($riwayat->previousPageUrl())
                    <a href="{{ $riwayat->appends(request()->query())->previousPageUrl() }}">Sebelumnya</a>
                @endif
                @if ($riwayat->nextPageUrl())
                    <a href="{{ $riwayat->appends(request()->query())->nextPageUrl() }}">Berikutnya</a>
                @endif
            </span>
        </div>
    </div>

    <div class="c" id="waktu-pencatatan" style="margin-top:16px">
        <h3>Waktu pencatatan</h3>
        <p class="s">
            Setiap catatan pemantauan memiliki dua penanda waktu. <strong>Diambil</strong> menunjukkan waktu sensor dan kamera membaca kondisi saluran di lapangan (baik secara berkala maupun pemantauan langsung). <strong>Diterima</strong> menunjukkan waktu server menyimpan data ke basis data. Selisih waktu yang cukup jauh menandakan adanya keterlambatan pengiriman atau sinkronisasi jaringan.
        </p>
    </div>
@endsection