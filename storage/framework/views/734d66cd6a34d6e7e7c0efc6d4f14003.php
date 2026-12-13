<?php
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
?>

<div class="cam <?php echo e($kelas ?? ''); ?>">
    <img
        data-bind="gambar"
        <?php if($gambarUrl): ?> src="<?php echo e($gambarUrl); ?>" <?php else: ?> hidden <?php endif; ?>
        alt="Gambar terbaru saluran drainase"
        width="640"
        height="360"
        onerror="this.hidden=true; const k=this.parentElement?.querySelector('[data-bind=gambar-kosong]'); if(k) k.hidden=false;"
    >
    <span data-bind="gambar-kosong" <?php if($gambarUrl): ?> hidden <?php endif; ?>>Belum ada gambar dari kamera.</span>
    <em data-bind="waktu-gambar" <?php if (! ($gambarUrl && $waktuGambarTeks)): ?> hidden <?php endif; ?>><?php echo e($waktuGambarTeks); ?></em>
</div><?php /**PATH D:\RAIDAS-web\resources\views/partials/kamera.blade.php ENDPATH**/ ?>