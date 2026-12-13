<?php
    $intervalMenitAwal = isset($intervalMenit) && is_numeric($intervalMenit)
        ? (float) $intervalMenit
        : (is_numeric(config('raidas.interval_menit')) ? (float) config('raidas.interval_menit') : null);

    $intervalDetikAwal = isset($intervalDetik) && is_numeric($intervalDetik)
        ? (int) round((float) $intervalDetik)
        : ($intervalMenitAwal !== null ? (int) round($intervalMenitAwal * 60) : null);
?>

<?php $__env->startSection('content'); ?>
    <style>
        .interval-wrap .c {
            padding: 34px 36px !important;
            min-height: 300px !important;
            border-radius: 18px !important;
        }
        .interval-wrap .head {
            margin-bottom: 14px !important;
        }
        .interval-wrap .head h3 {
            font-size: 21px !important;
        }
        .interval-wrap .s {
            font-size: 15px !important;
            line-height: 1.6 !important;
        }
        .interval-wrap .btn,
        .interval-wrap a.btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
            font-size: 14.5px !important;
            font-weight: 600 !important;
            padding: 10px 20px !important;
            border-radius: 11px !important;
        }
        .interval-wrap .btn:hover,
        .interval-wrap a.btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
        .interval-opts {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px !important;
        }
        .interval-opts button {
            padding: 12px 24px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            border-radius: 12px !important;
            border: 1px solid rgba(59, 130, 246, 0.45) !important;
            background: rgba(59, 130, 246, 0.12) !important;
            color: var(--tx) !important;
            cursor: pointer;
            transition: transform 160ms ease, background-color 180ms ease, color 180ms ease, box-shadow 180ms ease;
        }
        .interval-opts button:hover:not(:disabled) {
            transform: translateY(-1px);
            background: rgba(59, 130, 246, 0.24) !important;
            border-color: rgba(59, 130, 246, 0.75) !important;
        }
        .interval-opts button[aria-pressed="true"] {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border-color: rgba(59, 130, 246, 0.9) !important;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.28) !important;
        }
        .interval-opts button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .interval-status-box {
            margin-top: 20px !important;
            padding: 13px 16px;
            border-radius: 12px;
            border: 1px solid var(--bd);
            background: rgba(148, 163, 184, 0.08);
            font-size: 14.5px !important;
        }
    </style>

    <div class="interval-wrap">
        <div class="c" id="interval">
            <div class="head">
                <h3>Interval pemantauan</h3>
                <a class="btn d" href="<?php echo e(route('pengaturan.pengguna')); ?>">Lihat Pengguna</a>
            </div>

            <div class="s">Seberapa sering perangkat mengambil data otomatis. Perubahan dikirim ke Camera Backend IoT dan disinkronkan ke Firebase.</div>

            <div class="sw interval-opts" role="group" aria-label="Interval pemantauan">
                <button type="button" data-interval-detik="5" data-label="5 detik" aria-pressed="false" disabled>5 detik</button>
                <button type="button" data-interval-detik="1800" data-label="30 menit" aria-pressed="false" disabled>30 menit</button>
                <button type="button" data-interval-detik="3600" data-label="1 jam" aria-pressed="false" disabled>1 jam</button>
                <button type="button" data-interval-detik="7200" data-label="2 jam" aria-pressed="false" disabled>2 jam</button>
            </div>

            <p class="s interval-status-box" data-interval-status role="status">
                Memuat pengaturan dari perangkat…
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const buttons = Array.from(document.querySelectorAll('[data-interval-detik]'));
            const statusEl = document.querySelector('[data-interval-status]');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const deviceKey = window.RAIDAS?.deviceKey || 'raidas-01';

            let dbRefRaidas = null;
            let aktifDetik = <?php echo e($intervalDetikAwal !== null && $intervalDetikAwal > 0 ? $intervalDetikAwal : 'null'); ?>;

            const formatLabelDetik = (detik) => {
                const d = Number(detik);
                if (!Number.isFinite(d) || d <= 0) return '';
                if (d === 5) return '5 detik';
                if (d < 60) return `${d} detik`;
                if (d === 1800) return '30 menit';
                if (d === 3600) return '1 jam (60 menit)';
                if (d === 7200) return '2 jam (120 menit)';
                if (d % 3600 === 0) {
                    const jam = d / 3600;
                    return `${jam} jam (${d / 60} menit)`;
                }
                if (d % 60 === 0) {
                    return `${d / 60} menit`;
                }
                return `${(d / 60).toFixed(2)} menit (${d} detik)`;
            };

            const terapkanPilihan = (detik, pesan = null) => {
                const d = Number(detik);
                aktifDetik = Number.isFinite(d) && d > 0 ? Math.round(d) : null;

                buttons.forEach((btn) => {
                    const val = Number(btn.dataset.intervalDetik);
                    const terpilih = aktifDetik !== null && Math.abs(aktifDetik - val) <= 1;
                    btn.setAttribute('aria-pressed', terpilih ? 'true' : 'false');
                    btn.classList.toggle('active', terpilih);
                    btn.disabled = false;
                });

                if (statusEl) {
                    if (pesan) {
                        statusEl.textContent = pesan;
                    } else if (aktifDetik) {
                        statusEl.textContent = `Interval aktif saat ini: ${formatLabelDetik(aktifDetik)}.`;
                    } else {
                        statusEl.textContent = 'Perangkat belum menetapkan interval. Pilih salah satu untuk menyimpan.';
                    }
                }
            };

            const ekstrakDetik = (payload) => {
                if (!payload || typeof payload !== 'object') return null;

                const kandidatDetik = payload.interval_seconds
                    ?? payload.data?.interval_seconds
                    ?? payload.interval_detik
                    ?? payload.intervalDetik
                    ?? payload.pengaturan?.interval_detik
                    ?? payload.kontrol?.interval_detik
                    ?? payload.kontrol?.interval?.interval_detik
                    ?? null;

                const d = Number(kandidatDetik);
                if (Number.isFinite(d) && d > 0) {
                    return Math.round(d);
                }

                const kandidatMenit = payload.interval_menit
                    ?? payload.intervalMenit
                    ?? payload.pengaturan?.interval_menit
                    ?? payload.kontrol?.interval_menit
                    ?? payload.kontrol?.interval?.interval_menit
                    ?? null;

                const m = Number(kandidatMenit);
                if (Number.isFinite(m) && m > 0) {
                    return Math.round(m * 60);
                }

                return null;
            };

            const muatStatusBackend = async () => {
                try {
                    const res = await fetch('/kamera/interval', {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    if (!res.ok) return;
                    const data = await res.json().catch(() => ({}));
                    const detik = ekstrakDetik(data);
                    if (detik) {
                        terapkanPilihan(detik);
                    }
                } catch (_) {
                    // Biarkan status awal tetap tampil jika backend belum merespons saat load
                }
            };

            const simpanInterval = async (detik) => {
                const d = Number(detik);
                if (!Number.isFinite(d) || d <= 0) return;

                const detikBulat = Math.round(d);
                const menitNilai = detikBulat === 5
                    ? 0.083333
                    : (detikBulat % 60 === 0
                        ? detikBulat / 60
                        : Number((detikBulat / 60).toFixed(6)));

                buttons.forEach((b) => { b.disabled = true; });
                if (statusEl) {
                    statusEl.textContent = `Menyimpan interval ${formatLabelDetik(detikBulat)}…`;
                }

                let apiOk = false;
                let apiErr = '';
                let dataBackend = null;

                try {
                    const res = await fetch('/kamera/interval', {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            interval_seconds: detikBulat,
                        }),
                    });

                    dataBackend = await res.json().catch(() => ({}));
                    apiOk = res.ok && (dataBackend.ok !== false);
                    if (!apiOk) {
                        apiErr = dataBackend.message || `HTTP ${res.status}`;
                    }
                } catch (err) {
                    apiOk = false;
                    apiErr = err?.message || 'gagal terhubung ke Laravel';
                }

                let fbOk = false;
                let fbErr = '';
                const ts = Math.floor(Date.now() / 1000);

                if (dbRefRaidas) {
                    try {
                        await dbRefRaidas.child('kontrol/interval_detik').set(detikBulat);
                        await dbRefRaidas.child('kontrol/interval_menit').set(menitNilai);
                        await dbRefRaidas.child('pengaturan/interval_detik').set(detikBulat);
                        await dbRefRaidas.child('pengaturan/interval_menit').set(menitNilai);
                        await dbRefRaidas.child('kontrol/interval').update({
                            interval_detik: detikBulat,
                            interval_menit: menitNilai,
                            menit: menitNilai,
                            updated_at: ts,
                            device_key: deviceKey,
                        });
                        fbOk = true;
                    } catch (err) {
                        fbErr = err?.message || 'gagal tulis ke Firebase';
                    }
                }

                if (apiOk) {
                    const detikResmi = ekstrakDetik(dataBackend) || detikBulat;
                    terapkanPilihan(
                        detikResmi,
                        `Interval tersimpan (${formatLabelDetik(detikResmi)}) ke Camera Backend.${fbOk ? ' Firebase juga diperbarui.' : ''}`
                    );
                } else {
                    terapkanPilihan(
                        aktifDetik,
                        `Gagal memperbarui interval ke Camera Backend (${apiErr || fbErr || 'cek koneksi & IP'}).`
                    );
                }
            };

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    simpanInterval(btn.dataset.intervalDetik);
                });
            });

            window.addEventListener('raidas:reading', (e) => {
                const d = ekstrakDetik(e.detail);
                if (d) terapkanPilihan(d);
            });

            const cfg = window.RAIDAS?.firebase || null;
            if (window.firebase && cfg && cfg.databaseURL) {
                try {
                    if (!window.firebase.apps?.length) {
                        window.firebase.initializeApp(cfg);
                    }
                    dbRefRaidas = window.firebase.database().ref('RAIDAS');

                    dbRefRaidas.child('kontrol/interval_detik').on('value', (snap) => {
                        const val = Number(snap.val());
                        if (Number.isFinite(val) && val > 0) {
                            terapkanPilihan(Math.round(val));
                        }
                    });

                    dbRefRaidas.child('kontrol/interval_menit').on('value', (snap) => {
                        const val = Number(snap.val());
                        if (Number.isFinite(val) && val > 0) {
                            terapkanPilihan(Math.round(val * 60));
                        }
                    });

                    dbRefRaidas.child('pengaturan/interval_detik').on('value', (snap) => {
                        const val = Number(snap.val());
                        if (Number.isFinite(val) && val > 0) {
                            terapkanPilihan(Math.round(val));
                        }
                    });

                    dbRefRaidas.child('pengaturan/interval_menit').on('value', (snap) => {
                        const val = Number(snap.val());
                        if (Number.isFinite(val) && val > 0) {
                            terapkanPilihan(Math.round(val * 60));
                        }
                    });

                    dbRefRaidas.on('value', (snap) => {
                        const d = ekstrakDetik(snap.val());
                        if (d) terapkanPilihan(d);
                    }, () => {
                        terapkanPilihan(aktifDetik);
                    });
                } catch (_) {
                    terapkanPilihan(aktifDetik);
                }
            } else {
                terapkanPilihan(aktifDetik);
            }

            muatStatusBackend();
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'pengaturan',
    'judul' => 'Interval Data',
    'ket' => 'Pengaturan interval pengambilan data otomatis perangkat IoT',
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/pengaturan/interval.blade.php ENDPATH**/ ?>