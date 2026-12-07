@extends('layouts.app', [
    'bagian' => 'riwayat',
    'judul' => 'Riwayat Pemantauan',
    'ket' => 'Catatan data sensor, analisis CNN, dan waktu pencatatan saluran drainase'
])

@section('content')
    <style>
        .riwayat-filter-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .riwayat-filter-label {
            font-size: 13px;
            color: var(--mu);
            margin-right: 2px;
        }
        .riwayat-pager {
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
        .riwayat-waktu-box {
            margin-top: 16px;
        }
        .riwayat-waktu-box p {
            margin-top: 6px;
            line-height: 1.6;
        }
    </style>

    <div class="c" id="riwayat">
        <div class="head">
            <div>
                <h3>Riwayat pemantauan</h3>
                <p class="s">Log pembacaan sensor dan klasifikasi visual tersimpan</p>
            </div>

            <div class="riwayat-filter-wrap" role="group" aria-label="Filter sumber data">
                <span class="riwayat-filter-label">Sumber:</span>
                <div class="sw">
                    @foreach ([
                        null => 'Semua',
                        'Otomatis' => 'Otomatis',
                        'Langsung' => 'Langsung',
                        'kamera_esp32-01' => 'Kamera CNN',
                    ] as $nilai => $label)
                        <a
                            href="{{ route('riwayat', array_filter(['q' => $cari, 'sumber' => $nilai ?: null])) }}"
                            @if (($sumber ?: null) === ($nilai ?: null)) aria-current="true" @endif
                        >{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>

        @if ($cari !== '')
            <p class="note" role="status" style="margin:0 0 10px">
                Hasil untuk "<b>{{ $cari }}</b>".
                <a href="{{ route('riwayat', array_filter(['sumber' => $sumber])) }}">Hapus pencarian</a>
            </p>
        @endif

        @include('partials.tabel-riwayat', [
            'baris' => $riwayat,
            'kosongPesan' => ($cari !== '' || $sumber)
                ? 'Tidak ada pembacaan yang cocok dengan filter ini. Hapus pencarian atau pilih sumber Semua.'
                : 'Belum ada riwayat pemantauan yang tersimpan.'
        ])

        <div class="riwayat-pager">
            <span class="s">
                Halaman <b>{{ $riwayat->currentPage() }}</b> dari <b>{{ max($riwayat->lastPage(), 1) }}</b>
                · Total <b>{{ $riwayat->total() }}</b> pembacaan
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

    <div class="c riwayat-waktu-box" id="waktu-pencatatan">
        <h3>Waktu pencatatan</h3>
        <p class="s">
            Setiap catatan pemantauan memiliki dua penanda waktu. <strong>Diambil</strong> menunjukkan waktu sensor dan kamera membaca kondisi saluran di lapangan (baik secara berkala maupun pemantauan langsung). <strong>Diterima</strong> menunjukkan waktu server menyimpan data ke basis data. Selisih waktu yang cukup jauh menandakan adanya keterlambatan pengiriman atau sinkronisasi jaringan.
        </p>
    </div>
@endsection