<div class="tw" tabindex="0" role="region" aria-label="Tabel riwayat pemantauan, bisa digeser">
    <table>
        <thead>
            <tr>
                <?php $__currentLoopData = ['Diambil', 'Diterima', 'Sumber', 'Ketinggian', 'Kekeruhan', 'Sampah', 'Cahaya', 'Status']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kolom): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <th scope="col"><?php echo e($kolom); ?></th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </thead>
        <tbody <?php if(isset($live)): ?> data-live-rows="<?php echo e($live); ?>" <?php endif; ?>>
            <?php $__empty_1 = true; $__currentLoopData = $baris; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr data-at="<?php echo e($r['detik']); ?>">
                    <td><?php echo e($r['at']->translatedFormat('j M, H:i:s')); ?></td>
                    <td><?php echo e($r['diterima']->translatedFormat('j M, H:i:s')); ?></td>
                    <td><?php echo e($r['sumber']); ?></td>
                    <td><?php echo e(\App\Support\Klasifikasi::angka($r['air'])); ?> cm</td>
                    <td><?php echo e(\App\Support\Klasifikasi::angka($r['keruh'])); ?> NTU</td>
                    <td><?php echo e($r['level_sampah'] ?? 'Belum dianalisis'); ?></td>
                    <td><?php echo e($r['cahaya']); ?></td>
                    <td><?php echo $__env->make('partials.badge', ['label' => $r['status']], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr data-kosong-baris>
                    <td colspan="8"><?php echo e($kosongPesan ?? 'Belum ada pembacaan tersimpan. Baris pertama muncul setelah data dari perangkat disinkronkan.'); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php /**PATH D:\RAIDAS-main\resources\views/partials/tabel-riwayat.blade.php ENDPATH**/ ?>