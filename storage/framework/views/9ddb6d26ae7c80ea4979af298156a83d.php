<?php
    $kelasCnn = $terbaru['kelas'] ?? null;
    $labelKelas = filled($kelasCnn) ? strtoupper((string) $kelasCnn) : '–';

    $probTampil = isset($terbaru['prob_berisiko'])
        ? number_format((float) $terbaru['prob_berisiko'] * 100, 1, ',', '') . '%'
        : '–';

    $confidenceTampil = isset($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $waktuCnn = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuCnn) && filled($waktuCnn)) {
        $waktuCnn = \Illuminate\Support\Carbon::parse($waktuCnn);
    }

    $statusAwal = $terbaru['status'] ?? (
        $labelKelas === 'BERSIH' ? 'Aman' : (filled($labelKelas) && $labelKelas !== '–' ? 'Waspada' : 'Aman')
    );

    $sumberTampil = filled($terbaru['sumber'] ?? null)
        ? 'Kamera OV2640, ' . strtolower((string) $terbaru['sumber'])
        : (filled($terbaru['device_id'] ?? null) ? (string) $terbaru['device_id'] : 'Kamera OV2640, belum ada data');
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <style>
        .visual-card .bdg--lg {
            font-size: 16px !important;
            font-weight: 700 !important;
            padding: 6px 16px !important;
            border-radius: 999px;
            letter-spacing: 0.01em;
        }
        .visual-card .row {
            align-items: center;
            padding: 10px 0;
            font-size: 15px;
        }
        .visual-card .row b {
            font-size: 15.5px;
        }
    </style>

    <div class="c visual-card" style="max-width:760px">
        <?php echo $__env->make('partials.kamera', ['t' => $terbaru, 'kelas' => 'big'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="row" style="margin-top:14px">
            <span>Status kondisi</span>
            <span class="bdg <?php echo e(\App\Support\Klasifikasi::kelasBadge($statusAwal)); ?> bdg--lg" data-bind="status">
                <?php echo e($statusAwal); ?>

            </span>
        </div>

        <div class="row">
            <span>Kelas CNN</span>
            <span class="bdg <?php echo e(\App\Support\Klasifikasi::kelasBadge($labelKelas)); ?> bdg--lg" data-bind="deteksi">
                <?php echo e($labelKelas); ?>

            </span>
        </div>

        <div class="row">
            <span>Probabilitas berisiko</span>
            <b data-bind="level-sampah-teks"><?php echo e($probTampil); ?></b>
        </div>

        <div class="row">
            <span>Confidence CNN</span>
            <b data-bind="confidence"><?php echo e($confidenceTampil); ?></b>
        </div>

        <div class="row">
            <span>Waktu prediksi</span>
            <b data-bind="waktu"><?php echo e($waktuCnn ? $waktuCnn->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?></b>
        </div>

        <div class="row">
            <span>Sumber gambar</span>
            <b><?php echo e($sumberTampil); ?></b>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', ['bagian' => 'beranda', 'judul' => 'Visual Terkini', 'ket' => 'Kondisi saluran drainase '.config('raidas.lokasi')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/beranda/visual.blade.php ENDPATH**/ ?>