@extends('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Penumpukan Sampah',
    'ket' => 'Deteksi dan klasifikasi penumpukan sampah dari tangkapan kamera melalui CNN',
])

@section('content')
    @include('partials.kosong', ['ada' => $terbaru])

    <div class="c" id="sampah">
        <div class="head">
            <h3>Penumpukan sampah (CNN)</h3>
            <a class="btn d" href="{{ route('kamera') }}">Lihat Visual Terkini</a>
        </div>

        <div class="val" data-bind="level-sampah-teks">
            {{ $terbaru['level_sampah'] ?? 'Belum dianalisis' }}
        </div>

        <div class="s" data-bind="objek-teks">
            @isset($terbaru['objek'])
                CNN mendeteksi {{ $terbaru['objek'] }} objek sampah dari citra kamera.
            @else
                Hasil analisis CNN belum tersedia untuk pembacaan terakhir.
            @endisset
        </div>

        @if (!empty($terbaru['foto_url'] ?? null))
            <div style="margin-top:14px">
                <img
                    src="{{ $terbaru['foto_url'] }}"
                    alt="Citra kamera untuk analisis penumpukan sampah CNN"
                    style="max-width:100%;border-radius:10px;display:block"
                >
            </div>
        @endif
    </div>
@endsection