@extends('layouts.app', [
    'bagian' => 'riwayat',
    'judul' => 'Waktu Pencatatan',
    'ket' => 'Waktu pengambilan data di lapangan, waktu penerimaan server, dan selisih sinkronisasi'
])

@section('content')
    <style>
        .waktu-info-card p {
            margin-top: 6px;
            line-height: 1.6;
        }
        .waktu-tbl-wrap {
            margin-top: 12px;
        }
        .waktu-tbl th.num,
        .waktu-tbl td.num {
            text-align: right;
        }
        .waktu-tbl th.center,
        .waktu-tbl td.center {
            text-align: center;
        }
        .waktu-id {
            font-weight: 700;
            color: var(--tx);
            white-space: nowrap;
        }
        .waktu-sumber {
            white-space: nowrap;
        }
        .waktu-pager {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid var(--bd);
            font-size: 13.5px;
        }
    </style>

    <div class="c waktu-info-card">
        <h3>Keterangan waktu pencatatan</h3>
        <p class="s">
            Setiap catatan pemantauan memiliki dua penanda waktu. <strong>Diambil</strong> adalah waktu perangkat IoT dan kamera membaca kondisi saluran di lapangan (baik jadwal berkala, pemantauan langsung, maupun prediksi CNN). <strong>Diterima</strong> adalah waktu server menyimpan data ke basis data PostgreSQL. Selisih waktu yang besar menunjukkan adanya jeda pengiriman atau sinkronisasi jaringan.
        </p>
    </div>

    <div class="c" style="margin-top:16px">
        <div class="head">
            <div>
                <h3>Log waktu pencatatan data</h3>
                <p class="s">Perbandingan stempel waktu lapangan terhadap waktu penyimpanan server</p>
            </div>
            <a class="btn d" href="{{ route('riwayat') }}">Lihat Riwayat Pemantauan</a>
        </div>

        @if ($riwayat->count())
            <div class="tw waktu-tbl-wrap" tabindex="0" role="region" aria-label="Tabel log waktu pencatatan data">
                <table class="tbl waktu-tbl">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Sumber</th>
                            <th scope="col">Waktu Diambil</th>
                            <th scope="col">Waktu Diterima</th>
                            <th scope="col" class="center">Selisih</th>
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
                                $kelasSelisih = 'nt';
                                $detik = null;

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

                                    if ($detik <= 5) {
                                        $kelasSelisih = 'ok';
                                    } elseif ($detik <= 30) {
                                        $kelasSelisih = 'warn';
                                    } else {
                                        $kelasSelisih = 'bad';
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="waktu-id">{{ $item['id'] ?? ($item['id_pemantauan'] ?? '–') }}</td>
                                <td class="waktu-sumber">{{ $item['sumber'] ?? ($item['jenis_pemantauan'] ?? '–') }}</td>
                                <td>{{ $cDiambil ? $cDiambil->translatedFormat('j M Y, H.i.s') : '–' }}</td>
                                <td>{{ $cDiterima ? $cDiterima->translatedFormat('j M Y, H.i.s') : '–' }}</td>
                                <td class="center">
                                    @if ($detik !== null)
                                        <span class="bdg {{ $kelasSelisih }}">{{ $selisihTeks }}</span>
                                    @else
                                        <span class="bdg nt">–</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="waktu-pager">
                <span class="s">
                    Halaman <b>{{ $riwayat->currentPage() }}</b> dari <b>{{ max($riwayat->lastPage(), 1) }}</b>
                    · Total <b>{{ $riwayat->total() }}</b> catatan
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