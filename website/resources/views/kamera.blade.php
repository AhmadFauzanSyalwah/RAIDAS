@php
    $gambarUrl = $t['gambar'] ?? null;

    if (! $gambarUrl && ! empty($t['nama_file'] ?? null)) {
        $baseUrl = rtrim(config('app.fastapi_url', env('FASTAPI_URL', 'http://127.0.0.1:8000')), '/');
        $gambarUrl = $baseUrl . '/uploads/' . ltrim($t['nama_file'], '/');
    }

    $waktuGambar = $t['at'] ?? ($t['waktu_prediksi'] ?? null);
    if (is_string($waktuGambar) && filled($waktuGambar)) {
        $waktuGambar = \Illuminate\Support\Carbon::parse($waktuGambar);
    }
@endphp

<div class="cam {{ $kelas ?? '' }}">
    <img
        data-bind="gambar"
        @if ($gambarUrl) src="{{ $gambarUrl }}" @else hidden @endif
        alt="Gambar terbaru saluran drainase"
        width="640"
        height="360"
    >
    <span data-bind="gambar-kosong" @if ($gambarUrl) hidden @endif>Belum ada gambar dari kamera.</span>
    <em data-bind="waktu-gambar" @unless ($gambarUrl) hidden @endunless>{{ $waktuGambar ? $waktuGambar->translatedFormat('j M Y, H.i') : '' }}</em>
</div>