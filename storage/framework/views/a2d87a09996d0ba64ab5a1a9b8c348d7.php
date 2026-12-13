<?php use \App\Support\Klasifikasi; ?>

<?php
    $waktuTampil = $terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? null);
    if (is_string($waktuTampil) && filled($waktuTampil)) {
        $waktuTampil = \Illuminate\Support\Carbon::parse($waktuTampil);
    }

    $urlFoto = $terbaru['gambar'] ?? ($terbaru['foto_url'] ?? ($terbaru['url'] ?? null));

    $probAngka = isset($terbaru['prob_berisiko']) && is_numeric($terbaru['prob_berisiko'])
        ? max(0, min(100, (float) $terbaru['prob_berisiko'] * (abs((float) $terbaru['prob_berisiko']) <= 1 ? 100 : 1)))
        : null;

    $statusRaw = $terbaru['status']
        ?? ($terbaru['kelas']
        ?? ($terbaru['deteksi'] ?? null));

    if (filled($statusRaw) && strtoupper((string) $statusRaw) !== 'BELUM LENGKAP') {
        $statusTampil = strtoupper((string) $statusRaw);
    } elseif ($probAngka !== null) {
        if ($probAngka >= 60) {
            $statusTampil = 'PENUH';
        } elseif ($probAngka >= 20) {
            $statusTampil = 'KOTOR';
        } else {
            $statusTampil = 'BERSIH';
        }
    } else {
        $statusTampil = filled($urlFoto) ? 'MENUNGGU ANALISIS' : 'BELUM ADA DATA';
    }

    $kelasBadgeStatus = \App\Support\Klasifikasi::kelasBadge($statusTampil);

    $tingkatTampil = $probAngka !== null
        ? number_format($probAngka, 1, ',', '') . '%'
        : ($terbaru['level_sampah'] ?? 'Belum dianalisis');

    $confidenceTampil = isset($terbaru['confidence']) && is_numeric($terbaru['confidence'])
        ? number_format((float) $terbaru['confidence'] * (abs((float) $terbaru['confidence']) <= 1 ? 100 : 1), 1, ',', '') . '%'
        : '0%';

    $deteksiTampil = filled($terbaru['deteksi'] ?? null)
        ? strtoupper((string) $terbaru['deteksi'])
        : (filled($terbaru['kelas'] ?? null) ? strtoupper((string) $terbaru['kelas']) : $statusTampil);

    $sumberKamera = $terbaru['sumber'] ?? ($terbaru['device_id'] ?? 'esp32-01');

    $statusLower = mb_strtolower($statusTampil);
    if (str_contains($statusLower, 'penuh') || str_contains($statusLower, 'db')) {
        $catatanKondisi = 'Penumpukan sampah terdeteksi tinggi. Segera ambil gambar pembanding setelah pembersihan saluran bila diperlukan.';
    } elseif (str_contains($statusLower, 'kotor') || str_contains($statusLower, 'berisiko') || str_contains($statusLower, 'wb')) {
        $catatanKondisi = 'Terdeteksi penumpukan sampah pada saluran. Pantau secara berkala untuk mencegah penyumbatan.';
    } elseif (str_contains($statusLower, 'bersih') || str_contains($statusLower, 'sf')) {
        $catatanKondisi = 'Saluran dalam kondisi bersih. Pengambilan gambar langsung dapat dipakai untuk verifikasi berkala.';
    } else {
        $catatanKondisi = 'Tekan tombol "Ambil Gambar Sekarang" untuk memicu pengambilan foto terbaru dari kamera.';
    }
?>

<?php $__env->startSection('content'); ?>
    <?php echo $__env->make('partials.kosong', ['ada' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <style>
        .ambil-wrap .btn,
        .ambil-wrap a.btn,
        .ambil-modal .btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
            font-weight: 600 !important;
        }
        .ambil-wrap .btn:hover:not(:disabled),
        .ambil-wrap a.btn:hover,
        .ambil-modal .btn:hover:not(:disabled) {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
        .ambil-wrap .btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .ambil-hero-sub {
            font-size: 12.5px;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .ambil-status-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .ambil-grid {
            align-items: start;
        }
        .ambil-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ambil-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ambil-frame-wrap {
            margin-top: 12px;
            border-radius: 14px;
            overflow: hidden;
        }
        .ambil-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-top: 1px solid var(--bd);
            font-size: 14px;
        }
        .ambil-row:first-of-type {
            border-top: 0;
        }
        .ambil-row > span {
            color: var(--mu);
        }
        .ambil-row > b {
            font-weight: 700;
            color: var(--tx);
            text-align: right;
        }
        .ambil-note-box {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: rgba(148, 163, 184, 0.08);
            font-size: 13px;
            line-height: 1.5;
            color: var(--tx);
        }
        .ambil-note-box strong {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--mu);
            margin-bottom: 4px;
        }
        .ambil-foot-action {
            margin-top: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ambil-modal[hidden] {
            display: none;
        }
        .ambil-modal {
            position: fixed;
            inset: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .ambil-modal__backdrop {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.76);
            backdrop-filter: blur(3px);
        }
        .ambil-modal__box {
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
        .ambil-modal__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .ambil-modal__body img {
            display: block;
            width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.35);
        }
    </style>

    <div class="ambil-wrap">
        <div class="hero">
            <div>
                <div class="s">Pengambilan gambar langsung</div>
                <div class="ambil-hero-sub">Tingkat penumpukan terakhir</div>
                <div class="big" data-bind="level-sampah-teks"><?php echo e($tingkatTampil); ?></div>
                <p>Picu kamera untuk mengambil gambar kondisi saluran terkini tanpa menunggu jadwal berkala.</p>
            </div>

            <div class="box">
                <div class="s">Pembaruan terakhir</div>
                <b class="m" style="font-size:20px" data-bind="waktu">
                    <?php echo e($waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?>

                </b>
                <div class="ambil-status-bar">
                    <span class="s">Status kondisi:</span>
                    <span class="bdg <?php echo e($kelasBadgeStatus); ?>" data-bind="status"><?php echo e($statusTampil); ?></span>
                </div>
                <button class="btn" type="button" data-aksi="ambil" style="margin-top:12px">
                    Ambil Gambar Sekarang
                </button>
                <p class="s" data-ambil-status role="status" style="margin-top:8px"></p>
            </div>
        </div>

        <div class="g g2 ambil-grid">
            <div class="c">
                <div class="ambil-card-head">
                    <div>
                        <h3>Pratinjau gambar saluran</h3>
                        <p class="s">Hasil tangkapan terbaru sebelum atau sesudah pemicu kamera</p>
                    </div>

                    <div class="ambil-actions">
                        <button
                            type="button"
                            class="btn d"
                            data-buka-ambil
                            data-foto-url="<?php echo e($urlFoto ?? ''); ?>"
                            data-foto-judul="Pratinjau Gambar — <?php echo e($statusTampil); ?>"
                            data-foto-waktu="<?php echo e($waktuTampil ? $waktuTampil->translatedFormat('j M Y, H.i') : 'Belum ada data'); ?>"
                            <?php if(!filled($urlFoto)): ?> style="display:none" <?php endif; ?>
                        >
                            Perbesar
                        </button>
                        <a class="btn d" href="<?php echo e(route('kamera')); ?>">Lihat Visual Terkini</a>
                    </div>
                </div>

                <div class="ambil-frame-wrap" data-bind="kamera-frame">
                    <?php echo $__env->make('partials.kamera', ['t' => $terbaru], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>

            <div class="c">
                <h3>Ringkasan hasil deteksi</h3>
                <p class="s" style="margin-top:4px; margin-bottom:10px">
                    Data evaluasi model dari gambar saluran terakhir.
                </p>

                <div class="ambil-row">
                    <span>Confidence rata-rata</span>
                    <b data-bind="confidence"><?php echo e($confidenceTampil); ?></b>
                </div>
                <div class="ambil-row">
                    <span>Hasil deteksi</span>
                    <b data-bind="deteksi"><?php echo e($deteksiTampil); ?></b>
                </div>
                <div class="ambil-row">
                    <span>Sumber kamera</span>
                    <b data-bind="sumber-kamera"><?php echo e($sumberKamera); ?></b>
                </div>

                <div class="ambil-note-box">
                    <strong>Catatan pengambilan</strong>
                    <span data-bind="catatan-kondisi"><?php echo e($catatanKondisi); ?></span>
                </div>

                <div class="ambil-foot-action">
                    <span class="s">Cek riwayat klasifikasi sampah</span>
                    <a class="btn d" href="<?php echo e(route('riwayat')); ?>">Lihat Riwayat Prediksi</a>
                </div>
            </div>
        </div>
    </div>

    
    <div id="modalAmbilGambar" class="ambil-modal" hidden role="dialog" aria-modal="true" aria-labelledby="modalAmbilJudul">
        <div class="ambil-modal__backdrop" data-tutup-ambil></div>
        <div class="ambil-modal__box">
            <div class="ambil-modal__head">
                <div>
                    <h4 id="modalAmbilJudul" style="margin:0">Pratinjau Gambar Saluran</h4>
                    <div id="modalAmbilWaktu" class="s"></div>
                </div>
                <button type="button" class="btn d" data-tutup-ambil aria-label="Tutup pratinjau">Tutup</button>
            </div>
            <div class="ambil-modal__body">
                <img id="modalAmbilImg" src="" alt="Pratinjau gambar saluran">
                <p id="modalAmbilGagal" class="s" hidden style="margin-top:8px">
                    Gambar tidak dapat dimuat. Pastikan file gambar tersedia dan server aktif.
                </p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnAmbil = document.querySelector('[data-aksi="ambil"]');
            const elAmbilStatus = document.querySelector('[data-ambil-status]');
            const elTingkat = document.querySelector('[data-bind="level-sampah-teks"]');
            const elWaktu = document.querySelector('[data-bind="waktu"]');
            const elStatus = document.querySelector('[data-bind="status"]');
            const elConfidence = document.querySelector('[data-bind="confidence"]');
            const elDeteksi = document.querySelector('[data-bind="deteksi"]');
            const elCatatan = document.querySelector('[data-bind="catatan-kondisi"]');
            const frameWrap = document.querySelector('[data-bind="kamera-frame"]');
            const btnPerbesar = document.querySelector('[data-buka-ambil]');

            const modal = document.getElementById('modalAmbilGambar');
            const modalImg = document.getElementById('modalAmbilImg');
            const modalJudul = document.getElementById('modalAmbilJudul');
            const modalWaktu = document.getElementById('modalAmbilWaktu');
            const modalGagal = document.getElementById('modalAmbilGagal');

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const urlAmbil = window.RAIDAS?.url?.ambil || '';
            const deviceKey = window.RAIDAS?.deviceKey || 'raidas-01';

            let dbRefRaidas = null;

            const tutupModal = () => {
                if (!modal) return;
                modal.hidden = true;
                if (modalImg) modalImg.removeAttribute('src');
                if (modalGagal) modalGagal.hidden = true;
            };

            const bukaModal = (url, judul, waktu) => {
                if (!modal || !modalImg || !url) return;
                if (modalGagal) modalGagal.hidden = true;
                if (modalJudul) modalJudul.textContent = judul || 'Pratinjau Gambar Saluran';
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

            document.querySelectorAll('[data-tutup-ambil]').forEach((el) => {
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

            const terapkanHasilKamera = (data) => {
                if (!data || typeof data !== 'object') return;

                const fotoBaru = data.gambar ?? data.foto_url ?? data.url ?? null;
                const probNum = normalisasiPersen(data.prob_berisiko);
                const rawStatus = data.status ?? data.kelas ?? data.deteksi ?? null;

                let teksStatus = null;
                if (rawStatus && String(rawStatus).toUpperCase() !== 'BELUM LENGKAP') {
                    teksStatus = String(rawStatus).toUpperCase();
                } else if (probNum !== null) {
                    teksStatus = probNum >= 60 ? 'PENUH' : (probNum >= 20 ? 'KOTOR' : 'BERSIH');
                } else if (fotoBaru) {
                    teksStatus = 'MENUNGGU ANALISIS';
                }

                if (teksStatus && elStatus) {
                    elStatus.textContent = teksStatus;
                    elStatus.classList.remove('sf', 'wb', 'db', 'nt');
                    elStatus.classList.add(kelasBadge(teksStatus));
                }

                const probFmt = fmtPersen(data.prob_berisiko);
                if (probFmt && elTingkat) {
                    elTingkat.textContent = probFmt;
                } else if (data.level_sampah && elTingkat) {
                    elTingkat.textContent = String(data.level_sampah);
                }

                const confFmt = fmtPersen(data.confidence);
                if (confFmt && elConfidence) {
                    elConfidence.textContent = confFmt;
                }

                const deteksiBaru = data.deteksi ?? data.kelas ?? teksStatus;
                if (deteksiBaru && elDeteksi) {
                    elDeteksi.textContent = String(deteksiBaru).toUpperCase();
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
                    if (frameWrap) {
                        const imgEl = frameWrap.querySelector('img');
                        if (imgEl) {
                            imgEl.src = fotoBaru;
                        } else {
                            frameWrap.innerHTML = `<img src="${fotoBaru}" alt="Pratinjau gambar saluran" style="display:block;width:100%;border-radius:12px;">`;
                        }
                    }
                    if (btnPerbesar) {
                        btnPerbesar.style.display = '';
                        btnPerbesar.dataset.fotoUrl = fotoBaru;
                        btnPerbesar.dataset.fotoJudul = `Pratinjau Gambar — ${teksStatus || 'MENUNGGU ANALISIS'}`;
                        if (waktuTeks) btnPerbesar.dataset.fotoWaktu = waktuTeks;
                    }
                }

                if (elCatatan && teksStatus) {
                    const low = teksStatus.toLowerCase();
                    if (low.includes('penuh') || low.includes('db')) {
                        elCatatan.textContent = 'Penumpukan sampah terdeteksi tinggi. Segera ambil gambar pembanding setelah pembersihan saluran bila diperlukan.';
                    } else if (low.includes('kotor') || low.includes('berisiko') || low.includes('wb')) {
                        elCatatan.textContent = 'Terdeteksi penumpukan sampah pada saluran. Pantau secara berkala untuk mencegah penyumbatan.';
                    } else if (low.includes('bersih') || low.includes('sf')) {
                        elCatatan.textContent = 'Saluran dalam kondisi bersih. Pengambilan gambar langsung dapat dipakai untuk verifikasi berkala.';
                    }
                }
            };

            const picuAmbilGambar = async () => {
                if (!btnAmbil) return;
                btnAmbil.disabled = true;
                if (elAmbilStatus) elAmbilStatus.textContent = 'Mengirim perintah ambil gambar...';

                let fbOk = false;
                let fbErr = '';
                const ts = Math.floor(Date.now() / 1000);

                if (dbRefRaidas) {
                    try {
                        await dbRefRaidas.child('kontrol/ambil_gambar').set({
                            requested: true,
                            requested_at: ts,
                            device_key: deviceKey,
                        });
                        fbOk = true;
                    } catch (err) {
                        fbErr = err?.message || 'gagal tulis ke Firebase';
                    }
                }

                let apiOk = false;
                let apiPayload = null;
                if (urlAmbil) {
                    try {
                        const res = await fetch(urlAmbil, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                device_key: deviceKey,
                                requested_at: ts,
                            }),
                        });
                        apiOk = res.ok;
                        if (res.ok) {
                            apiPayload = await res.json().catch(() => null);
                        }
                    } catch (_) {
                        apiOk = false;
                    }
                }

                if (apiPayload && (apiPayload.data || apiPayload.terbaru)) {
                    terapkanHasilKamera(apiPayload.data || apiPayload.terbaru);
                }

                if (elAmbilStatus) {
                    if (fbOk || apiOk) {
                        elAmbilStatus.textContent = 'Perintah ambil gambar terkirim. Menunggu hasil foto terbaru...';
                    } else if (!dbRefRaidas && !urlAmbil) {
                        elAmbilStatus.textContent = 'Endpoint ambil gambar belum dikonfigurasi.';
                    } else {
                        elAmbilStatus.textContent = `Gagal memicu kamera${fbErr ? `: ${fbErr}` : ''}.`;
                    }
                }

                setTimeout(() => {
                    btnAmbil.disabled = false;
                }, 1500);
            };

            if (btnAmbil) {
                btnAmbil.addEventListener('click', picuAmbilGambar);
            }

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r || typeof r !== 'object') return;
                terapkanHasilKamera(r.kamera || r);
            });

            const cfg = window.RAIDAS?.firebase || null;
            if (window.firebase && cfg && cfg.databaseURL) {
                try {
                    if (!window.firebase.apps?.length) {
                        window.firebase.initializeApp(cfg);
                    }
                    dbRefRaidas = window.firebase.database().ref('RAIDAS');
                    dbRefRaidas.child('kamera').on('value', (snap) => {
                        const cam = snap.val();
                        if (!cam || typeof cam !== 'object') return;
                        terapkanHasilKamera(cam);
                        if (elAmbilStatus && (cam.gambar || cam.foto_url || cam.url)) {
                            elAmbilStatus.textContent = 'Gambar terbaru diterima.';
                        }
                    });
                } catch (_) {}
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'kamera',
    'judul' => 'Ambil Gambar',
    'ket' => 'Pengambilan gambar langsung saluran drainase ' . config('raidas.lokasi')
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/kamera/ambil.blade.php ENDPATH**/ ?>