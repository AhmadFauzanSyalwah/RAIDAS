<div class="cam <?php echo e($kelas ?? ''); ?>">
    <img data-bind="gambar" <?php if($t['gambar'] ?? null): ?> src="<?php echo e($t['gambar']); ?>" <?php else: ?> hidden <?php endif; ?> alt="Gambar terbaru saluran drainase" width="640" height="360">
    <span data-bind="gambar-kosong" <?php if($t['gambar'] ?? null): ?> hidden <?php endif; ?>>Belum ada gambar dari kamera.</span>
    <em data-bind="waktu-gambar" <?php if (! ($t['gambar'] ?? null)): ?> hidden <?php endif; ?>><?php echo e(isset($t['at']) ? $t['at']->translatedFormat('j M Y, H.i') : ''); ?></em>
</div>
<?php /**PATH D:\RAIDAS-main\resources\views/partials/kamera.blade.php ENDPATH**/ ?>