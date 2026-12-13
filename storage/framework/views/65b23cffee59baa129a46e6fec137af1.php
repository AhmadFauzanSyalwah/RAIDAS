<?php $__env->startSection('content'); ?>
    <style>
        .perangkat-wrap .g.g3 {
            gap: 18px !important;
        }
        .perangkat-wrap .g.g3 > .c {
            padding: 26px 28px !important;
            min-height: 175px !important;
            border-radius: 16px !important;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .perangkat-wrap .g.g3 > .c h3 {
            font-size: 19px !important;
            margin: 0 !important;
        }
        .perangkat-wrap .g.g3 > .c .s {
            font-size: 14px !important;
            line-height: 1.5 !important;
            margin-top: 6px !important;
        }
        .perangkat-wrap .perangkat-status-row {
            margin-top: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .perangkat-wrap .perangkat-status-row .bdg {
            font-size: 13px !important;
            padding: 5px 13px !important;
            font-weight: 700 !important;
        }
        .perangkat-wrap .perangkat-meta {
            font-size: 12.5px;
            color: var(--mu);
        }
        .perangkat-wrap .empty {
            grid-column: 1 / -1;
            padding: 36px 28px !important;
            border-radius: 16px !important;
            font-size: 15px !important;
        }
        .perangkat-wrap .konek-card {
            margin-top: 20px !important;
            padding: 28px 30px !important;
            border-radius: 16px !important;
        }
        .perangkat-wrap .konek-card h3 {
            font-size: 19px !important;
        }
        .perangkat-wrap .konek-card p.s {
            margin-top: 8px !important;
            font-size: 14.5px !important;
            line-height: 1.6 !important;
        }
        .perangkat-wrap .btn,
        .perangkat-wrap a.btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
            font-size: 14.5px !important;
            font-weight: 600 !important;
            padding: 10px 20px !important;
            border-radius: 11px !important;
        }
        .perangkat-wrap .btn:hover,
        .perangkat-wrap a.btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
    </style>

    <div class="perangkat-wrap">
        <div class="g g3" id="status">
            <?php $__empty_1 = true; $__currentLoopData = $perangkat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                    $kodePerangkat = strtolower((string) ($d->kode_perangkat ?? $d->jenis_perangkat ?? $d->id ?? ''));
                ?>
                <div class="c" data-perangkat-key="<?php echo e($kodePerangkat); ?>">
                    <div>
                        <h3><?php echo e($d->nama_perangkat); ?></h3>
                        <div class="s"><?php echo e(config('raidas.fungsi_perangkat.'.$d->jenis_perangkat, $d->jenis_perangkat)); ?></div>
                    </div>

                    <div class="perangkat-status-row">
                        <span data-bind="status-perangkat">
                            <?php echo $__env->make('partials.badge', ['label' => $d->status_perangkat], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </span>
                        <span class="perangkat-meta" data-bind="update-perangkat"></span>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="empty">
                    <b>Belum ada perangkat terdaftar.</b>
                    Jalankan <code>php artisan db:seed</code> untuk mengisi daftar perangkat prototipe.
                </div>
            <?php endif; ?>
        </div>

        <div class="c konek-card">
            <div class="head">
                <h3>Pantau konektivitas</h3>
                <a class="btn d" href="<?php echo e(route('perangkat.konektivitas')); ?>">Lihat Konektivitas</a>
            </div>
            <p class="s">
                Periksa status koneksi browser ke Firebase serta waktu penerimaan data terakhir di server.
            </p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const kartuList = Array.from(document.querySelectorAll('[data-perangkat-key]'));
            if (!kartuList.length) return;

            const fmtJam = (raw) => {
                if (!raw) return null;
                const d = typeof raw === 'number'
                    ? new Date(raw < 1e12 ? raw * 1000 : raw)
                    : new Date(raw);
                if (Number.isNaN(d.getTime())) return null;
                return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            };

            const kelasBadge = (label) => {
                const l = String(label || '').toLowerCase();
                if (l.includes('tidak aktif') || l.includes('offline') || l.includes('mati') || l.includes('error') || l.includes('db')) {
                    return 'db';
                }
                if (l.includes('waspada') || l.includes('gangguan') || l.includes('wb')) {
                    return 'wb';
                }
                if (l.includes('aktif') || l.includes('online') || l.includes('ok') || l.includes('sf')) {
                    return 'sf';
                }
                return 'nt';
            };

            const terapkanStatusPerangkat = (payload) => {
                if (!payload || typeof payload !== 'object') return;

                const waktuTeks = fmtJam(payload.diterima ?? payload.diterima_at ?? payload.at ?? payload.waktu_pemantauan);

                kartuList.forEach((kartu) => {
                    const key = (kartu.dataset.perangkatKey || '').toLowerCase();
                    const detail = payload.perangkat?.[key] ?? payload[key] ?? null;

                    let statusBaru = null;
                    if (detail && typeof detail === 'object') {
                        statusBaru = detail.status ?? detail.status_perangkat ?? null;
                    } else if (typeof detail === 'string') {
                        statusBaru = detail;
                    } else if (payload.status_perangkat || payload.online === true) {
                        statusBaru = payload.status_perangkat || 'Aktif';
                    }

                    if (statusBaru) {
                        const teks = String(statusBaru).toUpperCase();
                        const badgeEl = kartu.querySelector('[data-bind="status-perangkat"] .bdg, [data-bind="status-perangkat"]');
                        if (badgeEl) {
                            if (badgeEl.classList.contains('bdg')) {
                                badgeEl.textContent = teks;
                                badgeEl.classList.remove('sf', 'wb', 'db', 'nt');
                                badgeEl.classList.add(kelasBadge(teks));
                            } else {
                                badgeEl.innerHTML = `<span class="bdg ${kelasBadge(teks)}">${teks}</span>`;
                            }
                        }
                    }

                    const metaEl = kartu.querySelector('[data-bind="update-perangkat"]');
                    if (metaEl && waktuTeks) {
                        metaEl.textContent = `Sinkron ${waktuTeks}`;
                    }
                });
            };

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r || typeof r !== 'object') return;
                terapkanStatusPerangkat(r);
            });

            const cfg = window.RAIDAS?.firebase || null;
            if (window.firebase && cfg && cfg.databaseURL) {
                try {
                    if (!window.firebase.apps?.length) {
                        window.firebase.initializeApp(cfg);
                    }
                    window.firebase.database().ref('RAIDAS').on('value', (snap) => {
                        const val = snap.val();
                        if (val && typeof val === 'object') {
                            terapkanStatusPerangkat(val);
                        }
                    });
                } catch (_) {}
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'perangkat',
    'judul' => 'Status Perangkat',
    'ket' => 'Status perangkat keras IoT prototipe RAIDAS'
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/perangkat/status.blade.php ENDPATH**/ ?>