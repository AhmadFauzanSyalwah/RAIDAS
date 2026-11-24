<div class="cam {{ $kelas ?? '' }}">
    <img data-bind="gambar" @if ($t['gambar'] ?? null) src="{{ $t['gambar'] }}" @else hidden @endif alt="Gambar terbaru saluran drainase" width="640" height="360">
    <span data-bind="gambar-kosong" @if ($t['gambar'] ?? null) hidden @endif>Belum ada gambar dari kamera.</span>
    <em data-bind="waktu-gambar" @unless ($t['gambar'] ?? null) hidden @endunless>{{ isset($t['at']) ? $t['at']->translatedFormat('j M Y, H.i') : '' }}</em>
</div>
