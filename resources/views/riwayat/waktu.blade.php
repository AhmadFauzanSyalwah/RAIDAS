@extends('layouts.app', [
    'bagian' => 'database',
    'judul' => 'Waktu Pencatatan',
    'ket' => 'Waktu pengambilan data di lapangan, waktu penerimaan server, dan selisih sinkronisasi'
])

@section('content')
    <div class="c">
        <h3>Keterangan waktu pencatatan</h3>
        <p class="s">
            Setiap catatan pemantauan memiliki dua penanda waktu. <strong>Diambil</strong> adalah waktu perangkat IoT membaca sensor dan kamera di lapangan (baik jadwal berkala maupun pemantauan langsung). <strong>Diterima</strong> adalah waktu server menyimpan data ke basis data PostgreSQL. Selisih waktu yang besar menunjukkan adanya jeda pengiriman atau sinkronisasi jaringan.
        </p>
    </div>

    <div class="c" style="margin-top:16px">
        <div class="head">
            <h3>Log waktu pencatatan data</h3>
            <a class="btn d" href="{{ route('database') }}">Lihat Riwayat Pemantauan</a>
        </div>

        @if ($riwayat->count())
            <div class="tbl-wrap" style="margin-top:10px">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Sumber</th>
                            <th>Waktu Diambil</th>
                            <th>Waktu Diterima</th>
                            <th>Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayat as $item)
                            @php
                                $diambil = $item['at'] ?? null;
                                $diterima = $item['diterima_at'] ?? $item['created_at'] ?? null;
                                $selisihTeks = '–';

                                if ($diambil && $diterima) {
                                    $cDiambil = \Illuminate\Support\Carbon::parse($diambil);
                                    $cDiterima = \Illuminate\Support\Carbon::parse($diterima);
                                    $detik = abs($cDiterima->diffInSeconds($cDiambil));
                                    $selisihTeks = $detik . ' detik';
                                }
                            @endphp
                            <tr>
                                <td>{{ $item['id'] ?? $item['id_pemantauan'] ?? '–' }}</td>
                                <td>{{ $item['sumber'] ?? $item['jenis_pemantauan'] ?? '–' }}</td>
                                <td>{{ $diambil ? \Illuminate\Support\Carbon::parse($diambil)->translatedFormat('j M Y, H:i:s') : '–' }}</td>
                                <td>{{ $diterima ? \Illuminate\Support\Carbon::parse($diterima)->translatedFormat('j M Y, H:i:s') : '–' }}</td>
                                <td><b>{{ $selisihTeks }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pager">
                <span>
                    Halaman {{ $riwayat->currentPage() }} dari {{ max($riwayat->lastPage(), 1) }},
                    {{ $riwayat->total() }} catatan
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
        @else
            <p class="note">Belum ada data waktu pencatatan yang tersedia.</p>
        @endif
    </div>
@endsection