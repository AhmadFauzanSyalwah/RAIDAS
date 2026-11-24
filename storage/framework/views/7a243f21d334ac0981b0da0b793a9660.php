<?php $__env->startSection('content'); ?>
    <div class="g g3" id="status">
        <?php $__empty_1 = true; $__currentLoopData = $perangkat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="c">
                <h3><?php echo e($d->nama_perangkat); ?></h3>
                <div class="s"><?php echo e(config('raidas.fungsi_perangkat.'.$d->jenis_perangkat, $d->jenis_perangkat)); ?></div>
                <div style="margin-top:10px"><?php echo $__env->make('partials.badge', ['label' => $d->status_perangkat], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="empty"><b>Belum ada perangkat terdaftar.</b>Jalankan <code>php artisan db:seed</code> untuk mengisi daftar perangkat prototipe.</div>
        <?php endif; ?>
    </div>
    <div class="c" id="konektivitas" style="margin-top:16px">
        <h3>Konektivitas</h3>
        <div class="row"><span>Koneksi browser ke Firebase</span><b data-bind="koneksi">Memeriksa…</b></div>
        <div class="row"><span>Data terakhir diterima server</span><b><?php echo e(isset($terbaru['diterima']) ? $terbaru['diterima']->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?></b></div>
        <p class="note">Status perangkat berubah menjadi Tidak aktif bila tidak ada data selama 2,5 kali interval pemantauan.</p>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['bagian' => 'perangkat', 'judul' => 'Perangkat', 'ket' => 'Status perangkat IoT prototipe'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-main\resources\views/perangkat.blade.php ENDPATH**/ ?>