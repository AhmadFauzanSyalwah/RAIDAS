<?php $__env->startSection('content'); ?>
    <style>
        .led-page .c {
            padding: 32px 34px !important;
            border-radius: 18px !important;
        }

        .led-page .g2 .c {
            min-height: 255px !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
        }

        .led-page .c h3 {
            font-size: 20px !important;
            margin-bottom: 6px !important;
        }

        .led-page .c .s {
            font-size: 15px !important;
            line-height: 1.55 !important;
        }

        .led-page .val[data-bind="led"] {
            font-size: 44px !important;
            line-height: 1.1 !important;
            font-weight: 700 !important;
            margin-top: 8px !important;
        }

        .led-page .btn--lg {
            font-size: 16px !important;
            font-weight: 600 !important;
            padding: 12px 24px !important;
            border-radius: 11px;
            min-height: 44px;
            margin-top: 8px;
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
        }

        .led-page .btn--lg:hover:not(:disabled) {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }

        .led-page .sw {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .led-page .sw button {
            font-size: 15.5px !important;
            font-weight: 600 !important;
            padding: 11px 22px !important;
            border-radius: 11px;
            cursor: pointer;
            background: rgba(37, 99, 235, 0.14);
            color: inherit;
            border: 1px solid rgba(59, 130, 246, 0.45);
        }

        .led-page .sw button[aria-pressed="true"] {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border-color: rgba(59, 130, 246, 0.85) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .led-page button:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .led-page .bdg--lg {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 15px !important;
            line-height: 1.2 !important;
            font-weight: 700 !important;
            padding: 7px 18px !important;
            border-radius: 999px !important;
            margin-top: 10px !important;
            margin-bottom: 10px !important;
        }

        .led-page .c-log {
            min-height: 240px !important;
            padding: 34px 36px !important;
        }

        .led-page table th,
        .led-page table td {
            padding: 13px 16px !important;
            font-size: 15px !important;
        }
    </style>

    <div class="led-page">
        <div class="g g2">
            <div class="c">
                <div>
                    <h3>Mode kontrol LED</h3>
                    <div class="s">
                        Otomatis: ESP32 mengendalikan LED berdasarkan kondisi cahaya.
                        Manual: Operator mengendalikan LED melalui tombol.
                    </div>
                </div>

                <div class="sw" style="margin-top:16px" role="group" aria-label="Mode LED">
                    <button
                        type="button"
                        data-led-mode="otomatis"
                        aria-pressed="true"
                    >
                        Otomatis
                    </button>

                    <button
                        type="button"
                        data-led-mode="manual"
                        aria-pressed="false"
                    >
                        Manual
                    </button>
                </div>

                <p
                    class="s"
                    data-bind="led-mode-teks"
                    style="margin-top:14px"
                    role="status"
                >
                    Menghubungkan ke perangkat...
                </p>
            </div>

            <div class="c">
                <div>
                    <h3>Status LED 3W</h3>

                    <div class="val" data-bind="led">
                        Belum diketahui
                    </div>

                    <div>
                        <span class="bdg nt bdg--lg" data-bind="badge-led">
                            Menunggu perangkat
                        </span>
                    </div>
                </div>

                <div>
                    <button
                        class="btn btn--lg"
                        type="button"
                        data-led-toggle
                        disabled
                    >
                        Nyalakan LED
                    </button>

                    <p
                        class="s"
                        data-led-status
                        role="status"
                        style="margin-top:10px"
                    >
                        Menunggu status LED dari perangkat.
                    </p>
                </div>
            </div>
        </div>

        <div class="c c-log" style="margin-top:20px">
            <h3>Log aktivitas LED</h3>

            <div
                class="tw"
                tabindex="0"
                role="region"
                aria-label="Log aktivitas LED, bisa digeser"
                style="margin-top:12px"
            >
                <table style="min-width:420px">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Kejadian</th>
                            <th scope="col">Pemicu</th>
                        </tr>
                    </thead>

                    <tbody data-led-log>
                        <?php $__empty_1 = true; $__currentLoopData = $aktivitasLed; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $aktivitas): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td>
                                    <?php echo e(\Illuminate\Support\Carbon::parse($aktivitas->waktu_aktivitas)->format('d/m/Y H:i:s')); ?>

                                </td>

                                <td>
                                    <?php if($aktivitas->mode_led === 'otomatis'): ?>
                                        Mode diubah ke Otomatis
                                    <?php elseif($aktivitas->mode_led === 'manual' && $aktivitas->status_led === 'ON'): ?>
                                        LED 3W Menyala
                                    <?php elseif($aktivitas->mode_led === 'manual' && $aktivitas->status_led === 'OFF'): ?>
                                        LED 3W Mati
                                    <?php else: ?>
                                        Mode diubah ke <?php echo e(ucfirst($aktivitas->mode_led)); ?>

                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php echo e($aktivitas->aktor === 'firebase'
                                        ? 'Perangkat / Firebase'
                                        : ucfirst($aktivitas->aktor ?? $aktivitas->sumber ?? 'Sistem')); ?>

                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr data-kosong-baris>
                                <td colspan="3">
                                    Belum ada aktivitas LED.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnOtomatis = document.querySelector('[data-led-mode="otomatis"]');
            const btnManual = document.querySelector('[data-led-mode="manual"]');

            const elModeTeks = document.querySelector('[data-bind="led-mode-teks"]');
            const elLedVal = document.querySelector('[data-bind="led"]');
            const elBadgeLed = document.querySelector('[data-bind="badge-led"]');

            const btnToggle = document.querySelector('[data-led-toggle]');
            const elLedStatus = document.querySelector('[data-led-status]');

            const csrfToken =
                document.querySelector('meta[name="csrf-token"]')?.content || '';

            const urlKontrolLed = window.RAIDAS?.url?.led || '';

            let modeAktif = 'otomatis';
            let ledNyala = false;
            let statusSudahDiterima = false;
            let sedangMengirim = false;

            const normalisasiLed = (nilai) => {
                if (typeof nilai === 'boolean') {
                    return nilai;
                }

                const str = String(nilai ?? '').trim().toUpperCase();

                return ['ON', 'NYALA', 'MENYALA', 'TRUE', '1'].includes(str);
            };

            const kelasBadge = (nyala) => nyala ? 'sf' : 'nt';

            const sinkronModeUi = () => {
                const otomatis = modeAktif === 'otomatis';

                if (btnOtomatis) {
                    btnOtomatis.setAttribute(
                        'aria-pressed',
                        otomatis ? 'true' : 'false'
                    );
                }

                if (btnManual) {
                    btnManual.setAttribute(
                        'aria-pressed',
                        otomatis ? 'false' : 'true'
                    );
                }

                if (elModeTeks) {
                    elModeTeks.textContent = otomatis
                        ? 'Mode Otomatis aktif: ESP32 mengendalikan LED berdasarkan sensor cahaya.'
                        : 'Mode Manual aktif: LED dikendalikan melalui tombol operator.';
                }

                if (btnToggle) {
                    btnToggle.disabled =
                        otomatis || sedangMengirim || !statusSudahDiterima;
                }
            };

            const sinkronLedUi = (nyala, pesanStatus = '') => {
                ledNyala = Boolean(nyala);
                statusSudahDiterima = true;

                const label = ledNyala ? 'Menyala' : 'Mati';

                if (elLedVal) {
                    elLedVal.textContent = label;
                }

                if (elBadgeLed) {
                    elBadgeLed.textContent = label;

                    elBadgeLed.classList.remove('sf', 'nt', 'wb', 'db');
                    elBadgeLed.classList.add(kelasBadge(ledNyala));
                }

                if (btnToggle) {
                    btnToggle.textContent = ledNyala
                        ? 'Matikan LED'
                        : 'Nyalakan LED';
                }

                if (elLedStatus && pesanStatus) {
                    elLedStatus.textContent = pesanStatus;
                }

                sinkronModeUi();
            };

            const kirimPerintah = async (mode, on = undefined) => {
                if (!urlKontrolLed) {
                    throw new Error('URL kontrol LED belum dikonfigurasi.');
                }

                const body = { mode };

                if (typeof on === 'boolean') {
                    body.on = on;
                }

                const res = await fetch(urlKontrolLed, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(body),
                });

                const hasil = await res.json().catch(() => ({}));

                if (!res.ok) {
                    throw new Error(
                        hasil.message || 'Perintah LED gagal dikirim ke server.'
                    );
                }

                return hasil;
            };

            const aturLoading = (loading) => {
                sedangMengirim = loading;

                if (btnOtomatis) btnOtomatis.disabled = loading;
                if (btnManual) btnManual.disabled = loading;

                sinkronModeUi();
            };

            const ubahMode = async (mode) => {
                if (sedangMengirim || modeAktif === mode) return;

                const modeSebelumnya = modeAktif;

                aturLoading(true);

                if (elLedStatus) {
                    elLedStatus.textContent = `Mengirim perintah mode ${mode}...`;
                }

                try {
                    await kirimPerintah(mode);

                    modeAktif = mode;
                    sinkronModeUi();

                    if (elLedStatus) {
                        elLedStatus.textContent =
                            `Perintah mode ${mode} berhasil dikirim. Menunggu konfirmasi perangkat.`;
                    }
                } catch (error) {
                    modeAktif = modeSebelumnya;
                    sinkronModeUi();

                    if (elLedStatus) {
                        elLedStatus.textContent = error.message;
                    }
                } finally {
                    aturLoading(false);
                }
            };

            const toggleLed = async () => {
                if (
                    sedangMengirim ||
                    modeAktif !== 'manual' ||
                    !statusSudahDiterima
                ) {
                    return;
                }

                const perintahNyala = !ledNyala;

                aturLoading(true);

                if (elLedStatus) {
                    elLedStatus.textContent = perintahNyala
                        ? 'Mengirim perintah menyalakan LED...'
                        : 'Mengirim perintah mematikan LED...';
                }

                try {
                    await kirimPerintah('manual', perintahNyala);

                    if (elLedStatus) {
                        elLedStatus.textContent =
                            'Perintah berhasil dikirim. Menunggu status aktual dari ESP32.';
                    }
                } catch (error) {
                    if (elLedStatus) {
                        elLedStatus.textContent = error.message;
                    }
                } finally {
                    aturLoading(false);
                }
            };

            // Mode otomatis.
            btnOtomatis?.addEventListener('click', () => {
                ubahMode('otomatis');
            });

            // Mode manual.
            btnManual?.addEventListener('click', () => {
                ubahMode('manual');
            });

            // Tombol ON/OFF hanya aktif dalam mode manual.
            btnToggle?.addEventListener('click', toggleLed);

            // Menerima status LED dari listener Firebase di langsung.js.
            window.addEventListener('raidas:led', (event) => {
                const data = event.detail;

                if (!data || typeof data !== 'object') return;

                if (data.mode) {
                    modeAktif =
                        String(data.mode).toLowerCase() === 'manual'
                            ? 'manual'
                            : 'otomatis';
                }

                if (data.status !== null && data.status !== undefined) {
                    const nyala = normalisasiLed(data.status);

                    sinkronLedUi(
                        nyala,
                        `Status aktual LED diterima dari ESP32: ${nyala ? 'ON' : 'OFF'}.`
                    );
                } else {
                    sinkronModeUi();
                }
            });

            sinkronModeUi();

            if (!urlKontrolLed) {
                if (elModeTeks) {
                    elModeTeks.textContent =
                        'URL kontrol LED belum dikonfigurasi di server.';
                }

                if (elLedStatus) {
                    elLedStatus.textContent =
                        'Kontrol LED tidak tersedia.';
                }

                return;
            }

            if (elLedStatus) {
                elLedStatus.textContent =
                    'Menunggu data status LED dari Firebase.';
            }
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', ['bagian' => 'cahaya', 'judul' => 'Kontrol LED', 'ket' => 'Terang atau gelap dan kontrol LED'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/cahaya/led.blade.php ENDPATH**/ ?>