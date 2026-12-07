@php
    $dataKamera = is_array($t ?? null) ? $t : [];
    $gambarUrl = $dataKamera['gambar'] ?? ($dataKamera['foto_url'] ?? ($dataKamera['url'] ?? null));

    if (! $gambarUrl && ! empty($dataKamera['nama_file'] ?? null)) {
        $baseUrl = rtrim((string) config('services.fastapi.url', config('app.fastapi_url', env('FASTAPI_URL', 'http://127.0.0.1:8000'))), '/');
        $gambarUrl = $baseUrl . '/uploads/' . ltrim((string) $dataKamera['nama_file'], '/');
    }

    $waktuGambar = $dataKamera['at'] ?? ($dataKamera['waktu_prediksi'] ?? null);
    if (is_string($waktuGambar) && filled($waktuGambar)) {
        $waktuGambar = \Illuminate\Support\Carbon::parse($waktuGambar);
    }
    $waktuGambarTeks = $waktuGambar ? $waktuGambar->translatedFormat('j M Y, H.i') : '';
@endphp

<div class="cam {{ $kelas ?? '' }}">
    <img
        data-bind="gambar"
        @if ($gambarUrl) src="{{ $gambarUrl }}" @else hidden @endif
        alt="Gambar terbaru saluran drainase"
        width="640"
        height="360"
        onerror="this.hidden=true; const k=this.parentElement?.querySelector('[data-bind=gambar-kosong]'); if(k) k.hidden=false;"
    >
    <span data-bind="gambar-kosong" @if ($gambarUrl) hidden @endif>Belum ada gambar dari kamera.</span>
    <em data-bind="waktu-gambar" @unless ($gambarUrl && $waktuGambarTeks) hidden @endunless>{{ $waktuGambarTeks }}</em>
</div>