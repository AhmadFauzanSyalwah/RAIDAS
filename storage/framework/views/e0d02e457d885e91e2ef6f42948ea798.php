<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="hero">
        <div>
            <div class="s">Status kondisi saluran</div>

            <div class="big" data-bind="status-teks">
                <?php echo e($terbaru['status'] ?? 'Belum tersedia'); ?>

            </div>

            <p>
                Kondisi saluran drainase <?php echo e(config('raidas.lokasi')); ?>

            </p>
        </div>

        <div class="box">
            <div class="s">Pembaruan terakhir</div>

            <b class="m" style="font-size:20px" data-bind="waktu">
                <?php echo e(isset($terbaru['at']) ? $terbaru['at']->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?>

            </b>

            <div class="bar" aria-hidden="true">
                <i data-bind="progres"></i>
            </div>

            <div class="s" data-bind="hitung">
                Menunggu data pertama dari perangkat.
            </div>

            <button
                class="btn"
                type="button"
                data-aksi="ambil"
                style="margin-top:10px"
            >
                Ambil Data Sekarang
            </button>

            <p
                class="s"
                data-ambil-status
                role="status"
                style="margin-top:8px"
            ></p>
        </div>
    </div>

    <div class="g g3" style="margin-bottom:16px">

        
        <div class="c">
            <h3>Ketinggian air</h3>

            <div class="val">
                <span data-bind="air">
                    <?php echo e(\App\Support\Klasifikasi::angka($terbaru['air'] ?? null)); ?>

                </span>
                <small> cm</small>
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-air">
                    <?php echo e($terbaru['status_sensor_air'] ?? 'Belum tersedia'); ?>

                </span>
            </div>

            <?php echo $__env->make('partials.badge', [
                'label' => $terbaru['level_air'] ?? null,
                'bind' => 'level-air'
            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>

        
        <div class="c">
            <h3>Nilai sensor kekeruhan</h3>

            <div class="val">
                <span data-bind="keruh">
                    <?php echo e(\App\Support\Klasifikasi::angka($terbaru['nilai_adc'] ?? null)); ?>

                </span>
                <small> ADC</small>
            </div>

            <div class="s">
                Tegangan ADC:
                <span data-bind="tegangan-adc">
                    <?php echo e(\App\Support\Klasifikasi::angka($terbaru['tegangan_adc'] ?? null)); ?>

                </span>
                V
            </div>

            <div class="s">
                Status sensor:
                <span data-bind="status-sensor-keruh">
                    <?php echo e($terbaru['status_sensor_keruh'] ?? 'Belum tersedia'); ?>

                </span>
            </div>

            <div class="s">
                Kategori NTU belum tersedia karena sensor belum dikalibrasi.
            </div>
        </div>

        
        <div class="c">
            <h3>Penumpukan sampah</h3>

            <div class="val" data-bind="level-sampah-teks">
                <?php echo e($terbaru['level_sampah'] ?? 'Belum dianalisis'); ?>

            </div>

            <span class="bdg nt">
                Cahaya:
                <span data-bind="cahaya">
                    <?php echo e($terbaru['cahaya'] ?? '–'); ?>

                </span>
            </span>

            <div class="s" style="margin-top:10px">
                Status lampu:
                <span data-bind="status-lampu">
                    <?php echo e($terbaru['status_lampu'] ?? 'Belum tersedia'); ?>

                </span>
            </div>
        </div>
    </div>

    
    <div class="c">
        <div class="head">
            <h3>Riwayat aktivitas</h3>

            <a class="btn d" href="<?php echo e(route('database')); ?>">
                Lihat Selengkapnya
            </a>
        </div>

        <?php echo $__env->make('partials.tabel-riwayat', [
            'baris' => $riwayat,
            'live' => 6
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', [
    'bagian' => 'beranda',
    'judul' => 'Beranda',
    'ket' => 'Kondisi saluran drainase ' . config('raidas.lokasi')
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-main\resources\views/beranda.blade.php ENDPATH**/ ?>