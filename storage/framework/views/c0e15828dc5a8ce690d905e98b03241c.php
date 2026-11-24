<?php $__env->startSection('content'); ?>
    <div class="c" id="riwayat">
        <div class="head">
            <h3>Riwayat pemantauan</h3>
            <div class="sw" role="group" aria-label="Filter sumber data">Sumber:
                <?php $__currentLoopData = [null => 'Semua', 'Otomatis' => 'Otomatis', 'Langsung' => 'Langsung']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $nilai => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('database', array_filter(['q' => $cari, 'sumber' => $nilai ?: null]))); ?>" <?php if(($sumber ?: null) === ($nilai ?: null)): ?> aria-current="true" <?php endif; ?>><?php echo e($label); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <?php if($cari !== ''): ?>
            <p class="note" role="status" style="margin:0 0 8px">Hasil untuk "<?php echo e($cari); ?>". <a href="<?php echo e(route('database', array_filter(['sumber' => $sumber]))); ?>">Hapus pencarian</a></p>
        <?php endif; ?>
        <?php echo $__env->make('partials.tabel-riwayat', ['baris' => $riwayat, 'kosongPesan' => ($cari !== '' || $sumber) ? 'Tidak ada pembacaan yang cocok dengan filter ini. Hapus pencarian atau pilih sumber Semua.' : null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="pager">
            <span>Halaman <?php echo e($riwayat->currentPage()); ?> dari <?php echo e(max($riwayat->lastPage(), 1)); ?>, <?php echo e($riwayat->total()); ?> pembacaan</span>
            <span class="sw">
                <?php if($riwayat->previousPageUrl()): ?> <a href="<?php echo e($riwayat->previousPageUrl()); ?>">Sebelumnya</a> <?php endif; ?>
                <?php if($riwayat->nextPageUrl()): ?> <a href="<?php echo e($riwayat->nextPageUrl()); ?>">Berikutnya</a> <?php endif; ?>
            </span>
        </div>
    </div>
    <div class="c" id="waktu-pencatatan" style="margin-top:16px">
        <h3>Waktu pencatatan</h3>
        <p class="s">Setiap data punya dua waktu. Diambil adalah jam sensor membaca di lapangan. Diterima adalah saat server menyimpannya ke database. Selisih yang besar berarti sinkronisasi tertunda.</p>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['bagian' => 'database', 'judul' => 'Database', 'ket' => 'Riwayat data pemantauan'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-main\resources\views/database.blade.php ENDPATH**/ ?>