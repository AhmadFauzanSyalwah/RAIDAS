<?php $__env->startSection('content'); ?>
    <style>
        .waktu-wrap .c {
            padding: 24px 26px !important;
            border-radius: 16px !important;
        }
        .waktu-wrap .btn,
        .waktu-wrap a.btn,
        .waktu-wrap .sw a {
            font-weight: 600 !important;
            border-radius: 10px !important;
        }
        .waktu-wrap .btn,
        .waktu-wrap a.btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
        }
        .waktu-wrap .btn:hover,
        .waktu-wrap a.btn:hover,
        .waktu-wrap .sw a:hover,
        .waktu-wrap .sw a[aria-current="true"] {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
            border-color: rgba(59, 130, 246, 0.85) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.24) !important;
        }
        .waktu-info-card p {
            margin-top: 8px;
            line-height: 1.65;
        }
        .waktu-tbl-wrap {
            margin-top: 14px;
        }
        .waktu-tbl th.num,
        .waktu-tbl td.num {
            text-align: right;
        }
        .waktu-tbl th.center,
        .waktu-tbl td.center {
            text-align: center;
        }
        .waktu-id {
            font-weight: 700;
            color: var(--tx);
            white-space: nowrap;
        }
        .waktu-sumber {
            white-space: nowrap;
        }
        .waktu-pager {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--bd);
            font-size: 13.5px;
        }
    </style>

    <div class="waktu-wrap">
        <div class="c waktu-info-card">
            <h3>Keterangan waktu pencatatan</h3>
            <p class="s">
                Setiap catatan pemantauan memiliki dua penanda waktu. <strong>Diambil</strong> adalah waktu perangkat IoT dan kamera membaca kondisi saluran di lapangan (baik jadwal berkala, pemantauan langsung, maupun prediksi CNN). <strong>Diterima</strong> adalah waktu server menyimpan data ke basis data PostgreSQL. Selisih waktu yang besar menunjukkan adanya jeda pengiriman atau sinkronisasi jaringan.
            </p>
        </div>

        <div class="c" style="margin-top:18px">
            <div class="head">
                <div>
                    <h3>Log waktu pencatatan data</h3>
                    <p class="s">Perbandingan stempel waktu lapangan terhadap waktu penyimpanan server</p>
                </div>
                <a class="btn d" href="<?php echo e(route('riwayat')); ?>">Lihat Riwayat Pemantauan</a>
            </div>

            <?php if($riwayat->count()): ?>
                <div class="tw waktu-tbl-wrap" tabindex="0" role="region" aria-label="Tabel log waktu pencatatan data">
                    <table class="tbl waktu-tbl">
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Sumber</th>
                                <th scope="col">Waktu Diambil</th>
                                <th scope="col">Waktu Diterima</th>
                                <th scope="col" class="center">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $riwayat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $diambil = $item['at'] ?? ($item['waktu_prediksi'] ?? null);
                                    $diterima = $item['diterima'] ?? ($item['diterima_at'] ?? ($item['created_at'] ?? null));

                                    $cDiambil = filled($diambil) ? \Illuminate\Support\Carbon::parse($diambil) : null;
                                    $cDiterima = filled($diterima) ? \Illuminate\Support\Carbon::parse($diterima) : null;

                                    $selisihTeks = '–';
                                    $kelasSelisih = 'nt';
                                    $detik = null;

                                    if ($cDiambil && $cDiterima) {
                                        $detik = (int) abs($cDiterima->diffInSeconds($cDiambil));
                                        if ($detik < 60) {
                                            $selisihTeks = $detik . ' detik';
                                        } elseif ($detik < 3600) {
                                            $menit = intdiv($detik, 60);
                                            $sisaDetik = $detik % 60;
                                            $selisihTeks = $sisaDetik > 0 ? "{$menit} mnt {$sisaDetik} dtk" : "{$menit} menit";
                                        } else {
                                            $jam = intdiv($detik, 3600);
                                            $sisaMenit = intdiv($detik % 3600, 60);
                                            $selisihTeks = $sisaMenit > 0 ? "{$jam} jam {$sisaMenit} mnt" : "{$jam} jam";
                                        }

                                        if ($detik <= 5) {
                                            $kelasSelisih = 'sf';
                                        } elseif ($detik <= 30) {
                                            $kelasSelisih = 'wb';
                                        } else {
                                            $kelasSelisih = 'db';
                                        }
                                    }
                                ?>
                                <tr>
                                    <td class="waktu-id"><?php echo e($item['id'] ?? ($item['id_pemantauan'] ?? '–')); ?></td>
                                    <td class="waktu-sumber"><?php echo e($item['sumber'] ?? ($item['jenis_pemantauan'] ?? '–')); ?></td>
                                    <td><?php echo e($cDiambil ? $cDiambil->translatedFormat('j M Y, H.i.s') : '–'); ?></td>
                                    <td><?php echo e($cDiterima ? $cDiterima->translatedFormat('j M Y, H.i.s') : '–'); ?></td>
                                    <td class="center">
                                        <?php if($detik !== null): ?>
                                            <span class="bdg <?php echo e($kelasSelisih); ?>"><?php echo e($selisihTeks); ?></span>
                                        <?php else: ?>
                                            <span class="bdg nt">–</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>

                <div class="waktu-pager">
                    <span class="s">
                        Halaman <b><?php echo e($riwayat->currentPage()); ?></b> dari <b><?php echo e(max($riwayat->lastPage(), 1)); ?></b>
                        · Total <b><?php echo e($riwayat->total()); ?></b> catatan
                    </span>
                    <span class="sw">
                        <?php if($riwayat->previousPageUrl()): ?>
                            <a href="<?php echo e($riwayat->appends(request()->query())->previousPageUrl()); ?>">Sebelumnya</a>
                        <?php endif; ?>
                        <?php if($riwayat->nextPageUrl()): ?>
                            <a href="<?php echo e($riwayat->appends(request()->query())->nextPageUrl()); ?>">Berikutnya</a>
                        <?php endif; ?>
                    </span>
                </div>
            <?php else: ?>
                <p class="note">Belum ada data waktu pencatatan yang tersedia.</p>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'riwayat',
    'judul' => 'Waktu Pencatatan',
    'ket' => 'Waktu pengambilan data di lapangan, waktu penerimaan server, dan selisih sinkronisasi'
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/riwayat/waktu.blade.php ENDPATH**/ ?>