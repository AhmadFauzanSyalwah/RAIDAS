<?php use \App\Support\Klasifikasi; ?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="g g2">
        
        <div class="c" id="ketinggian">
            <h3>Ketinggian air</h3>

            <div class="val">
                <span data-bind="air">
                    <?php echo e(Klasifikasi::angka($terbaru['air'] ?? null)); ?>

                </span>
                <small> cm</small>
            </div>

            <div class="s">
                Sensor ultrasonik AJ-SR04M
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-air">
                    <?php echo e($terbaru['status_sensor_air'] ?? 'Belum tersedia'); ?>

                </span>
            </div>

            <div class="s">
                Status air:
                <span data-bind="status-air">
                    <?php echo e($terbaru['status_air'] ?? 'Belum tersedia'); ?>

                </span>
            </div>

            <?php echo $__env->make('partials.badge', [
                'label' => $terbaru['level_air'] ?? null,
                'bind' => 'level-air'
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>

        
        <div class="c" id="kekeruhan">
            <h3>Kekeruhan air</h3>

            <div class="val">
                <span data-bind="nilai-adc">
                    <?php echo e(Klasifikasi::angka(isset($terbaru['nilai_adc']) ? (float) $terbaru['nilai_adc'] : null)); ?>

                </span>
                <small> ADC</small>
            </div>

            <div class="s">
                Tegangan ADC:
                <?php echo e(Klasifikasi::angka(isset($terbaru['tegangan_adc']) ? (float) $terbaru['tegangan_adc'] : null)); ?>

                V
            </div>

            <div class="s">
                Tegangan sensor:
                <?php echo e(Klasifikasi::angka(isset($terbaru['tegangan_sensor']) ? (float) $terbaru['tegangan_sensor'] : null)); ?>

                V
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-keruh">
                    <?php echo e($terbaru['status_sensor_keruh'] ?? 'Belum tersedia'); ?>

                </span>
            </div>

            <div class="s">
                Nilai NTU belum tersedia karena sensor belum dikalibrasi.
            </div>
        </div>
    </div>

    
    <div class="c p" style="margin-top:16px">
        <h3>Grafik ketinggian dan kekeruhan air, 24 jam terakhir</h3>
        <?php echo $__env->make('partials.grafik', ['deret' => $deret], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    
    <div class="c" id="sampah" style="margin-top:16px">
        <h3>Tingkat penumpukan sampah</h3>

        <div class="val" data-bind="level-sampah-teks">
            <?php echo e($terbaru['level_sampah'] ?? 'Belum dianalisis'); ?>

        </div>

        <div class="s" data-bind="objek-teks">
            <?php if(isset($terbaru['objek'])): ?>
                YOLO mendeteksi <?php echo e($terbaru['objek']); ?> objek sampah.
            <?php else: ?>
                Hasil analisis YOLO belum tersedia untuk pembacaan terakhir.
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', ['bagian' => 'air', 'judul' => 'Air', 'ket' => 'Ketinggian, kekeruhan, dan sampah'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-main\resources\views/air.blade.php ENDPATH**/ ?>