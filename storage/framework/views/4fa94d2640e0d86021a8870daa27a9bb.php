<?php use \App\Support\Klasifikasi; ?>

<?php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil);
    }

    $statusRaw = $terbaru['status'] ?? ($terbaru['kelas'] ?? null);
    $statusTampil = filled($statusRaw) ? strtoupper((string) $statusRaw) : null;
    $kelasBadgeStatus = \App\Support\Klasifikasi::kelasBadge($statusRaw);

    $probAngka = isset($terbaru['prob_berisiko']) && is_numeric($terbaru['prob_berisiko'])
        ? max(0, min(100, (float) $terbaru['prob_berisiko'] * (abs((float) $terbaru['prob_berisiko']) <= 1 ? 100 : 1)))
        : null;

    $tingkatTampil = $probAngka !== null
        ? number_format($probAngka, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence']) && is_numeric($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '–';

    $sumberKamera = $terbaru['sumber'] ?? ($terbaru['device_id'] ?? 'Kamera Saluran');
    $urlFoto = $terbaru['gambar'] ?? ($terbaru['foto_url'] ?? ($terbaru['url'] ?? null));

    $statusLower = mb_strtolower((string) ($statusRaw ?? ''));
    if (str_contains($statusLower, 'penuh') || str_contains($statusLower, 'db')) {
        $catatanKondisi = 'Penumpukan sampah terdeteksi pada tingkat tinggi. Saluran berpotensi tersumbat dan perlu segera dibersihkan.';
    } elseif (str_contains($statusLower, 'kotor') || str_contains($statusLower, 'berisiko') || str_contains($statusLower, 'wb')) {
        $catatanKondisi = 'Terdapat sampah di area saluran. Pantau perkembangan penumpukan agar tidak menghambat aliran air.';
    } elseif (str_contains($statusLower, 'bersih') || str_contains($statusLower, 'sf')) {
        $catatanKondisi = 'Kondisi visual saluran terpantau bersih tanpa penumpukan sampah berarti.';
    } else {
        $catatanKondisi = 'Menunggu hasil klasifikasi model CNN dari gambar terbaru saluran.';
    }
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <style>
        .visual-grid {
            align-items: start;
        }
        .visual-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .visual-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .visual-frame-wrap {
            margin-top: 12px;
            border-radius: 14px;
            overflow: hidden;
        }
        .visual-meta {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--bd);
        }
        .visual-meta .note {
            margin-top: 0;
        }
        .visual-cnn-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .visual-cnn-sub {
            font-size: 13px;
            color: var(--mu);
            margin-bottom: 14px;
        }
        .visual-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-top: 1px solid var(--bd);
            font-size: 14px;
        }
        .visual-row:first-of-type {
            border-top: 0;
        }
        .visual-row > span {
            color: var(--mu);
        }
        .visual-row > b {
            font-weight: 700;
            color: var(--tx);
            text-align: right;
        }
        .visual-meter {
            width: 100%;
            height: 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
            overflow: hidden;
            margin-top: 6px;
        }
        .visual-meter > i {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #38bdf8, #ef4444);
            transition: width 240ms ease;
        }
        .visual-note-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: rgba(148, 163, 184, 0.08);
            font-size: 13px;
            line-height: 1.5;
            color: var(--tx);
        }
        .visual-note-box strong {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .visual-foot-action {
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .visual-modal[hidden] {
            display: none;
        }
        .visual-modal {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .visual-modal__backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.76);
            backdrop-filter: blur(3px);
        }
        .visual-modal__box {
            position: relative;
            z-index: 1;
            width: min(760px, 100%);
            max-height: 90vh;
            overflow: auto;
            border-radius: 16px;
            padding: 18px;
            background: var(--card);
            border: 1px solid var(--bd);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .visual-modal__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .visual-modal__body img {
            display: block;
            width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.35);
        }
    </style>

    <div class="g g2 visual-grid">
        <div class="c">
            <div class="visual-card-head">
                <div>
                    <h3>Gambar terkini saluran</h3>
                    <p class="s">Tangkapan kamera terbaru pada saluran drainase</p>
                </div>

                <div class="visual-actions">
                    <?php if(filled($urlFoto)): ?>
                        <button
                            type="button"
                            class="btn d"
                            data-buka-visual
                            data-foto-url="<?php echo e($urlFoto); ?>"
                            data-foto-judul="Gambar Terkini — <?php echo e($statusTampil ?? 'Tanpa Status'); ?>"
                            data-foto-waktu="<?php echo e($waktuTampil ? $waktuTampil->translatedFormat('j M Y, H:i') : 'Belum ada data'); ?>"
                        >
                            Perbesar
                        </button>
                    <?php endif; ?>
                    <a class="btn" href="<?php echo e(route('kamera.ambil')); ?>">Ambil Gambar</a>
                </div>
            </div>

            <div class="visual-frame-wrap">
                <?php echo $__env->make('partials.kamera', ['t' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <div class="visual-meta">
                <p class="note">
                    Waktu pengambilan:
                    <b data-bind="waktu"><?php echo e($waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?></b>
                </p>
            </div>
        </div>

        <div class="c">
            <div class="visual-cnn-head">
                <h3>Hasil analisis CNN</h3>
                <span class="bdg nt">Model CNN</span>
            </div>
            <p class="visual-cnn-sub">Ringkasan klasifikasi kondisi penumpukan sampah dari gambar terkini.</p>

            <div class="visual-row">
                <span>Status kondisi</span>
                <?php if($statusTampil): ?>
                    <span class="bdg <?php echo e($kelasBadgeStatus); ?>" data-bind="status"><?php echo e($statusTampil); ?></span>
                <?php else: ?>
                    <span class="bdg nt" data-bind="status">Belum tersedia</span>
                <?php endif; ?>
            </div>

            <div class="visual-row" style="flex-direction:column; align-items:stretch; gap:4px;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                    <span style="color:var(--mu)">Tingkat penumpukan</span>
                    <b data-bind="level-sampah-teks"><?php echo e($tingkatTampil); ?></b>
                </div>
                <?php if($probAngka !== null): ?>
                    <div class="visual-meter" aria-hidden="true">
                        <i style="width: <?php echo e(number_format($probAngka, 1, '.', '')); ?>%"></i>
                    </div>
                <?php endif; ?>
            </div>

            <div class="visual-row">
                <span>Confidence rata-rata</span>
                <b data-bind="confidence"><?php echo e($confidenceTampil); ?></b>
            </div>

            <div class="visual-row">
                <span>Sumber kamera</span>
                <b><?php echo e($sumberKamera); ?></b>
            </div>

            <div class="visual-note-box">
                <strong>Catatan kondisi</strong>
                <span><?php echo e($catatanKondisi); ?></span>
            </div>

            <div class="visual-foot-action">
                <span class="s">Arsip hasil deteksi sebelumnya</span>
                <a class="btn d" href="<?php echo e(route('riwayat')); ?>">Lihat Riwayat Prediksi</a>
            </div>
        </div>
    </div>

    
    <div id="modalVisualTerkini" class="visual-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modalVisualJudul">
        <div class="visual-modal__backdrop" data-tutup-visual></div>
        <div class="visual-modal__box">
            <div class="visual-modal__head">
                <div>
                    <h4 id="modalVisualJudul" style="margin:0">Gambar Terkini Saluran</h4>
                    <div id="modalVisualWaktu" class="s"></div>
                </div>
                <button type="button" class="btn d" data-tutup-visual aria-label="Tutup pratinjau">Tutup</button>
            </div>
            <div class="visual-modal__body">
                <img id="modalVisualImg" src="" alt="Pratinjau gambar terkini saluran">
                <p id="modalVisualGagal" class="s" hidden style="margin-top:8px">
                    Gambar tidak dapat dimuat. Pastikan file gambar tersedia dan server aktif.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('modalVisualTerkini');
            const modalImg = document.getElementById('modalVisualImg');
            const modalJudul = document.getElementById('modalVisualJudul');
            const modalWaktu = document.getElementById('modalVisualWaktu');
            const modalGagal = document.getElementById('modalVisualGagal');

            const tutupModal = () => {
                if (!modal) return;
                modal.hidden = true;
                if (modalImg) modalImg.removeAttribute('src');
                if (modalGagal) modalGagal.hidden = true;
            };

            document.querySelectorAll('[data-buka-visual]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!modal || !modalImg) return;
                    if (modalGagal) modalGagal.hidden = true;
                    if (modalJudul) modalJudul.textContent = btn.dataset.fotoJudul || 'Gambar Terkini Saluran';
                    if (modalWaktu) modalWaktu.textContent = btn.dataset.fotoWaktu || '';
                    modalImg.onerror = () => {
                        if (modalGagal) modalGagal.hidden = false;
                    };
                    modalImg.onload = () => {
                        if (modalGagal) modalGagal.hidden = true;
                    };
                    modalImg.src = btn.dataset.fotoUrl || '';
                    modal.hidden = false;
                });
            });

            document.querySelectorAll('[data-tutup-visual]').forEach((el) => {
                el.addEventListener('click', tutupModal);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.hidden) {
                    tutupModal();
                }
            });
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Visual Terkini',
    'ket' => 'Gambar terkini saluran dan hasil analisis CNN'
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/kamera/visual.blade.php ENDPATH**/ ?>