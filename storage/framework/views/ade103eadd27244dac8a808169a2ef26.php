<?php use \App\Support\Klasifikasi; ?>

<?php
    $terbaruAman = is_array($terbaru ?? null) ? $terbaru : [];

    $probAngka = isset($terbaruAman['prob_berisiko']) && is_numeric($terbaruAman['prob_berisiko'])
        ? max(0, min(100, (float) $terbaruAman['prob_berisiko'] * (abs((float) $terbaruAman['prob_berisiko']) <= 1 ? 100 : 1)))
        : null;

    $gambarTampil = $terbaruAman['gambar'] ?? ($terbaruAman['foto_url'] ?? ($terbaruAman['url'] ?? null));
    if (! $gambarTampil && ! empty($terbaruAman['nama_file'] ?? null)) {
        $baseUrl = rtrim((string) config('app.fastapi_url', env('FASTAPI_URL', 'http://127.0.0.1:8000')), '/');
        $gambarTampil = $baseUrl . '/uploads/' . ltrim((string) $terbaruAman['nama_file'], '/');
    }

    $kelasCnn = $terbaruAman['kelas'] ?? ($terbaruAman['status'] ?? ($terbaruAman['deteksi'] ?? null));
    if (filled($kelasCnn) && strtoupper((string) $kelasCnn) !== 'BELUM LENGKAP') {
        $labelKelas = strtoupper((string) $kelasCnn);
    } elseif ($probAngka !== null) {
        if ($probAngka >= 60) {
            $labelKelas = 'PENUH';
        } elseif ($probAngka >= 20) {
            $labelKelas = 'KOTOR';
        } else {
            $labelKelas = 'BERSIH';
        }
    } else {
        $labelKelas = filled($gambarTampil) ? 'MENUNGGU ANALISIS' : 'BELUM ADA DATA';
    }

    $kelasBadge = \App\Support\Klasifikasi::kelasBadge($labelKelas);

    $tingkatTampil = $probAngka !== null
        ? number_format($probAngka, 1, ',', '') . '%'
        : ($terbaruAman['level_sampah'] ?? '0%');

    $confidenceTampil = isset($terbaruAman['confidence']) && is_numeric($terbaruAman['confidence'])
        ? number_format((float) $terbaruAman['confidence'] * (abs((float) $terbaruAman['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '0%';

    $waktuCnn = $terbaruAman['at'] ?? ($terbaruAman['waktu_prediksi'] ?? null);
    if (is_string($waktuCnn) && filled($waktuCnn)) {
        $waktuCnn = \Illuminate\Support\Carbon::parse($waktuCnn);
    }

    $statusLower = mb_strtolower($labelKelas);
    if (str_contains($statusLower, 'penuh') || str_contains($statusLower, 'db')) {
        $catatanKondisi = 'Penumpukan sampah terdeteksi pada tingkat tinggi. Saluran berpotensi tersumbat dan perlu segera dibersihkan.';
    } elseif (str_contains($statusLower, 'kotor') || str_contains($statusLower, 'berisiko') || str_contains($statusLower, 'wb')) {
        $catatanKondisi = 'Terdapat sampah di area saluran. Pantau perkembangan penumpukan agar tidak menghambat aliran air.';
    } elseif (str_contains($statusLower, 'bersih') || str_contains($statusLower, 'sf')) {
        $catatanKondisi = 'Kondisi visual saluran terpantau bersih tanpa penumpukan sampah berarti.';
    } else {
        $catatanKondisi = 'Menunggu hasil klasifikasi model CNN dari tangkapan kamera saluran.';
    }
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaruAman ?: null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <style>
        .sampah-wrap .btn,
        .sampah-wrap a.btn,
        .sampah-modal .btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
            font-weight: 600 !important;
        }
        .sampah-wrap .btn:hover:not(:disabled),
        .sampah-wrap a.btn:hover,
        .sampah-modal .btn:hover:not(:disabled) {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
        .sampah-head-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .sampah-top-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .sampah-top-summary .bdg {
            font-size: 14px !important;
            padding: 6px 14px !important;
            font-weight: 700 !important;
        }
        .sampah-meter {
            width: 100%;
            max-width: 420px;
            height: 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.22);
            overflow: hidden;
            margin-top: 10px;
        }
        .sampah-meter > i {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, #38bdf8, #2563eb, #ef4444);
            transition: width 240ms ease;
        }
        .sampah-img-wrap {
            margin-top: 16px;
            padding: 12px;
            border-radius: 14px;
            border: 1px solid var(--bd);
            background: rgba(15, 23, 42, 0.22);
            display: flex;
            justify-content: center;
        }
        .sampah-img-wrap img {
            max-width: 100%;
            max-height: 400px;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 10px;
            display: block;
        }
        .sampah-note-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: rgba(148, 163, 184, 0.08);
            font-size: 13px;
            line-height: 1.5;
            color: var(--tx);
        }
        .sampah-note-box strong {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .sampah-modal[hidden] {
            display: none;
        }
        .sampah-modal {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .sampah-modal__backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.76);
            backdrop-filter: blur(3px);
        }
        .sampah-modal__box {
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
        .sampah-modal__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .sampah-modal__body img {
            display: block;
            width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.35);
        }
    </style>

    <div class="sampah-wrap">
        <div class="c" id="sampah">
            <div class="head">
                <h3>Penumpukan sampah (CNN)</h3>
                <div class="sampah-head-actions">
                    <button
                        type="button"
                        class="btn d"
                        data-buka-sampah
                        data-foto-url="<?php echo e($gambarTampil ?? ''); ?>"
                        data-foto-judul="Penumpukan Sampah — <?php echo e($labelKelas); ?>"
                        data-foto-waktu="<?php echo e($waktuCnn ? $waktuCnn->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?>"
                        <?php if(empty($gambarTampil)): ?> style="display:none" <?php endif; ?>
                    >
                        Perbesar
                    </button>
                    <a class="btn d" href="<?php echo e(route('kamera')); ?>">Lihat Visual Terkini</a>
                </div>
            </div>

            <div class="sampah-top-summary">
                <div class="val" style="margin:0" data-bind="level-sampah-teks">
                    <?php echo e($tingkatTampil); ?>

                </div>

                <span class="bdg <?php echo e($kelasBadge); ?>" data-bind="status"><?php echo e($labelKelas); ?></span>
            </div>

            <div class="sampah-meter" aria-hidden="true" data-bind="meter-wrap" <?php if($probAngka === null): ?> style="display:none" <?php endif; ?>>
                <i data-bind="meter-bar" style="width: <?php echo e(number_format($probAngka ?? 0, 1, '.', '')); ?>%"></i>
            </div>

            <div class="s" style="margin-top:10px" data-bind="objek-teks">
                Klasifikasi CNN: <b data-bind="kelas-teks"><?php echo e($labelKelas); ?></b>
                · Confidence: <b data-bind="confidence"><?php echo e($confidenceTampil); ?></b>
                <?php if($waktuCnn): ?>
                    · Waktu: <b data-bind="waktu"><?php echo e($waktuCnn->translatedFormat('j M Y, H.i')); ?></b>
                <?php else: ?>
                    · Waktu: <b data-bind="waktu">Belum ada data</b>
                <?php endif; ?>
            </div>

            <div class="sampah-img-wrap" data-bind="gambar-wrap" <?php if(empty($gambarTampil)): ?> style="display:none" <?php endif; ?>>
                <img
                    data-bind="gambar"
                    src="<?php echo e($gambarTampil ?? ''); ?>"
                    alt="Citra kamera untuk analisis penumpukan sampah CNN"
                >
            </div>

            <div class="sampah-note-box">
                <strong>Catatan kondisi</strong>
                <span data-bind="catatan-kondisi"><?php echo e($catatanKondisi); ?></span>
            </div>
        </div>
    </div>

    
    <div id="modalSampah" class="sampah-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modalSampahJudul">
        <div class="sampah-modal__backdrop" data-tutup-sampah></div>
        <div class="sampah-modal__box">
            <div class="sampah-modal__head">
                <div>
                    <h4 id="modalSampahJudul" style="margin:0">Citra Kamera Saluran</h4>
                    <div id="modalSampahWaktu" class="s"></div>
                </div>
                <button type="button" class="btn d" data-tutup-sampah aria-label="Tutup pratinjau">Tutup</button>
            </div>
            <div class="sampah-modal__body">
                <img id="modalSampahImg" src="" alt="Pratinjau citra kamera saluran">
                <p id="modalSampahGagal" class="s" hidden style="margin-top:8px">
                    Gambar tidak dapat dimuat. Pastikan file gambar tersedia dan server aktif.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const elTingkat = document.querySelector('[data-bind="level-sampah-teks"]');
            const elStatus = document.querySelector('[data-bind="status"]');
            const elKelasTeks = document.querySelector('[data-bind="kelas-teks"]');
            const elConfidence = document.querySelector('[data-bind="confidence"]');
            const elWaktu = document.querySelector('[data-bind="waktu"]');
            const elCatatan = document.querySelector('[data-bind="catatan-kondisi"]');
            const meterWrap = document.querySelector('[data-bind="meter-wrap"]');
            const meterBar = document.querySelector('[data-bind="meter-bar"]');
            const imgWrap = document.querySelector('[data-bind="gambar-wrap"]');
            const imgEl = document.querySelector('[data-bind="gambar"]');
            const btnPerbesar = document.querySelector('[data-buka-sampah]');

            const modal = document.getElementById('modalSampah');
            const modalImg = document.getElementById('modalSampahImg');
            const modalJudul = document.getElementById('modalSampahJudul');
            const modalWaktu = document.getElementById('modalSampahWaktu');
            const modalGagal = document.getElementById('modalSampahGagal');

            const tutupModal = () => {
                if (!modal) return;
                modal.hidden = true;
                if (modalImg) modalImg.removeAttribute('src');
                if (modalGagal) modalGagal.hidden = true;
            };

            const bukaModal = (url, judul, waktu) => {
                if (!modal || !modalImg || !url) return;
                if (modalGagal) modalGagal.hidden = true;
                if (modalJudul) modalJudul.textContent = judul || 'Citra Kamera Saluran';
                if (modalWaktu) modalWaktu.textContent = waktu || '';
                modalImg.onerror = () => {
                    if (modalGagal) modalGagal.hidden = false;
                };
                modalImg.onload = () => {
                    if (modalGagal) modalGagal.hidden = true;
                };
                modalImg.src = url;
                modal.hidden = false;
            };

            if (btnPerbesar) {
                btnPerbesar.addEventListener('click', () => {
                    bukaModal(
                        btnPerbesar.dataset.fotoUrl,
                        btnPerbesar.dataset.fotoJudul,
                        btnPerbesar.dataset.fotoWaktu
                    );
                });
            }

            document.querySelectorAll('[data-tutup-sampah]').forEach((el) => {
                el.addEventListener('click', tutupModal);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modal && !modal.hidden) {
                    tutupModal();
                }
            });

            const kelasBadge = (label) => {
                const l = String(label || '').toLowerCase();
                if (l.includes('penuh') || l.includes('bahaya') || l.includes('db')) return 'db';
                if (l.includes('kotor') || l.includes('berisiko') || l.includes('waspada') || l.includes('wb')) return 'wb';
                if (l.includes('bersih') || l.includes('aman') || l.includes('sf')) return 'sf';
                return 'nt';
            };

            const normalisasiPersen = (val) => {
                if (val === null || val === undefined || val === '' || !Number.isFinite(Number(val))) return null;
                let n = Number(val);
                if (Math.abs(n) <= 1) n = n * 100;
                return Math.max(0, Math.min(100, n));
            };

            const fmtPersen = (val) => {
                const n = normalisasiPersen(val);
                if (n === null) return null;
                return n.toFixed(1).replace('.', ',') + '%';
            };

            const terapkanDataSampah = (data) => {
                if (!data || typeof data !== 'object') return;

                const fotoBaru = data.gambar ?? data.foto_url ?? data.url ?? null;
                const probNum = normalisasiPersen(data.prob_berisiko);
                const rawKelas = data.kelas ?? data.status ?? data.deteksi ?? null;

                let label = null;
                if (rawKelas && String(rawKelas).toUpperCase() !== 'BELUM LENGKAP') {
                    label = String(rawKelas).toUpperCase();
                } else if (probNum !== null) {
                    label = probNum >= 60 ? 'PENUH' : (probNum >= 20 ? 'KOTOR' : 'BERSIH');
                } else if (fotoBaru) {
                    label = 'MENUNGGU ANALISIS';
                }

                if (label) {
                    if (elStatus) {
                        elStatus.textContent = label;
                        elStatus.classList.remove('sf', 'wb', 'db', 'nt');
                        elStatus.classList.add(kelasBadge(label));
                    }
                    if (elKelasTeks) elKelasTeks.textContent = label;
                }

                if (probNum !== null) {
                    if (elTingkat) elTingkat.textContent = fmtPersen(probNum);
                    if (meterWrap) meterWrap.style.display = '';
                    if (meterBar) meterBar.style.width = `${probNum.toFixed(1)}%`;
                }

                const confFmt = fmtPersen(data.confidence);
                if (confFmt && elConfidence) {
                    elConfidence.textContent = confFmt;
                }

                const waktuBaru = data.at ?? data.waktu_prediksi ?? null;
                let waktuTeks = null;
                if (waktuBaru) {
                    const d = new Date(waktuBaru);
                    waktuTeks = Number.isNaN(d.getTime())
                        ? String(waktuBaru)
                        : d.toLocaleString('id-ID', {
                            day: 'numeric',
                            month: 'short',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit',
                        });
                    if (elWaktu) elWaktu.textContent = waktuTeks;
                }

                if (fotoBaru) {
                    if (imgWrap) imgWrap.style.display = '';
                    if (imgEl) imgEl.src = fotoBaru;
                    if (btnPerbesar) {
                        btnPerbesar.style.display = '';
                        btnPerbesar.dataset.fotoUrl = fotoBaru;
                        btnPerbesar.dataset.fotoJudul = `Penumpukan Sampah — ${label || 'MENUNGGU ANALISIS'}`;
                        if (waktuTeks) btnPerbesar.dataset.fotoWaktu = waktuTeks;
                    }
                }

                if (elCatatan && label) {
                    const low = label.toLowerCase();
                    if (low.includes('penuh') || low.includes('db')) {
                        elCatatan.textContent = 'Penumpukan sampah terdeteksi pada tingkat tinggi. Saluran berpotensi tersumbat dan perlu segera dibersihkan.';
                    } else if (low.includes('kotor') || low.includes('berisiko') || low.includes('wb')) {
                        elCatatan.textContent = 'Terdapat sampah di area saluran. Pantau perkembangan penumpukan agar tidak menghambat aliran air.';
                    } else if (low.includes('bersih') || low.includes('sf')) {
                        elCatatan.textContent = 'Kondisi visual saluran terpantau bersih tanpa penumpukan sampah berarti.';
                    }
                }
            };

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r || typeof r !== 'object') return;
                terapkanDataSampah(r.sampah || r.cnn || r.kamera || r);
            });

            const cfg = window.RAIDAS?.firebase || null;
            if (window.firebase && cfg && cfg.databaseURL) {
                try {
                    if (!window.firebase.apps?.length) {
                        window.firebase.initializeApp(cfg);
                    }
                    const refRaidas = window.firebase.database().ref('RAIDAS');
                    refRaidas.child('kamera').on('value', (snap) => {
                        const cam = snap.val();
                        if (cam && typeof cam === 'object') terapkanDataSampah(cam);
                    });
                    refRaidas.child('sampah').on('value', (snap) => {
                        const sp = snap.val();
                        if (sp && typeof sp === 'object') terapkanDataSampah(sp);
                    });
                } catch (_) {}
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Penumpukan Sampah',
    'ket' => 'Deteksi dan klasifikasi penumpukan sampah dari tangkapan kamera melalui CNN',
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/kamera/penumpukan.blade.php ENDPATH**/ ?>