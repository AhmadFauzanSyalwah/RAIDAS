<?php use \App\Support\Klasifikasi; ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="g g2">
        <div class="c" id="visual-terkini">
            <h3>Gambar terkini saluran</h3>
            <div style="margin-top:10px"><?php echo $__env->make('partials.kamera', ['t' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
            <div id="ambil-gambar">
                <button class="btn" type="button" data-aksi="ambil" style="margin-top:14px">Ambil Gambar Sekarang</button>
                <p class="s" data-ambil-status role="status" style="margin-top:8px"></p>
            </div>
        </div>
        <div class="c">
            <h3>Hasil analisis YOLO</h3>
            <div class="row"><span>Status kondisi</span><?php echo $__env->make('partials.badge', ['label' => $terbaru['status'] ?? null, 'bind' => 'status'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
            <div class="row"><span>Objek sampah</span><b data-bind="objek"><?php echo e($terbaru['objek'] ?? '–'); ?></b></div>
            <div class="row"><span>Tingkat penumpukan</span><b data-bind="level-sampah-teks"><?php echo e($terbaru['level_sampah'] ?? 'Belum dianalisis'); ?></b></div>
            <div class="row"><span>Confidence rata-rata</span><b data-bind="confidence"><?php echo e(isset($terbaru['confidence']) ? number_format($terbaru['confidence'], 2, ',', '') : '–'); ?></b></div>
            <div class="row"><span>Hasil deteksi</span><b data-bind="deteksi"><?php echo e(filled($terbaru['deteksi'] ?? null) ? $terbaru['deteksi'] : '–'); ?></b></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['bagian' => 'kamera', 'judul' => 'Kamera', 'ket' => 'Visual saluran dan hasil YOLO'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-main\resources\views/kamera.blade.php ENDPATH**/ ?>