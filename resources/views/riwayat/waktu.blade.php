@extends('layouts.app', [
    'bagian' => 'database',
    'judul' => 'Waktu Pencatatan',
    'ket' => 'Waktu pengambilan data di lapangan, waktu penerimaan server, dan selisih sinkronisasi'
])

@section('content')
    <div class="c">
        <h3>Keterangan waktu pencatatan</h3>
        <p class="s">
            Setiap catatan pemantauan memiliki dua penanda waktu. <strong>Diambil</strong> adalah waktu perangkat IoT dan kamera membaca kondisi saluran di lapangan (baik jadwal berkala, pemantauan langsung, maupun prediksi CNN). <strong>Diterima</strong> adalah waktu server menyimpan data ke basis data PostgreSQL. Selisih waktu yang besar menunjukkan adanya jeda pengiriman atau sinkronisasi jaringan.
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
                                $diambil = $item['at'] ?? ($item['waktu_prediksi'] ?? null);
                                $diterima = $item['diterima'] ?? ($item['diterima_at'] ?? ($item['created_at'] ?? null));

                                $cDiambil = filled($diambil) ? \Illuminate\Support\Carbon::parse($diambil) : null;
                                $cDiterima = filled($diterima) ? \Illuminate\Support\Carbon::parse($diterima) : null;

                                $selisihTeks = '–';
                                if ($cDiambil && $cDiterima) {
                                    $detik = (int) abs($cDiterima->diffInSeconds($cDiambil));
                                    if ($detik < 60) {
                                        $selisihTeks = $detik . ' detik';
                                    } elseif ($detik < 3600) {
                                        $menit = intdiv($detik, 60);
                                        $sisaDetik = $detik % 60;
                                        $selisihTeks = $sisaDetik > 0 ? "{$menit} mnt {$sisaDetik} dtk" : "{$menit} menit";
                                    } else {
                                        $jam = intdiv($detik, 3600);
                                        $sisaMenit = intdiv($detik % 3600, 60);
                                        $selisihTeks = $sisaMenit > 0 ? "{$jam} jam {$sisaMenit} mnt" : "{$jam} jam";
                                    }
                                }
                            @endphp
                            <tr>
                                <td>{{ $item['id'] ?? ($item['id_pemantauan'] ?? '–') }}</td>
                                <td>{{ $item['sumber'] ?? ($item['jenis_pemantauan'] ?? '–') }}</td>
                                <td>{{ $cDiambil ? $cDiambil->translatedFormat('j M Y, H.i.s') : '–' }}</td>
                                <td>{{ $cDiterima ? $cDiterima->translatedFormat('j M Y, H.i.s') : '–' }}</td>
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