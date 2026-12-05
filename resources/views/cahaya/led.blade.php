@extends('layouts.app', ['bagian' => 'cahaya', 'judul' => 'Kontrol LED', 'ket' => 'Terang atau gelap dan kontrol LED'])

@section('content')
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
                    <div class="s">Otomatis: LED menyala sendiri saat kondisi gelap. Manual: Anda yang menyalakan dan mematikan.</div>
                </div>
                <div class="sw" style="margin-top:16px" role="group" aria-label="Mode LED">
                    <button type="button" data-led-mode="otomatis" aria-pressed="true">Otomatis</button>
                    <button type="button" data-led-mode="manual" aria-pressed="false">Manual</button>
                </div>
                <p class="s" data-bind="led-mode-teks" style="margin-top:14px" role="status">Menghubungkan ke Firebase...</p>
            </div>

            <div class="c">
                <div>
                    <h3>Status LED 3W</h3>
                    <div class="val" data-bind="led">Mati</div>
                    <div>
                        <span class="bdg nt bdg--lg" data-bind="badge-led">Mati</span>
                    </div>
                </div>
                <div>
                    <button class="btn btn--lg" type="button" data-led-toggle>Nyalakan LED</button>
                    <p class="s" data-led-status role="status" style="margin-top:10px">Siap mengontrol LED 3W.</p>
                </div>
            </div>
        </div>

        <div class="c c-log" style="margin-top:20px">
            <h3>Log aktivitas LED</h3>
            <div class="tw" tabindex="0" role="region" aria-label="Log aktivitas LED, bisa digeser" style="margin-top:12px">
                <table style="min-width:420px">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Kejadian</th>
                            <th scope="col">Pemicu</th>
                        </tr>
                    </thead>
                    <tbody data-led-log>
                        <tr data-kosong-baris>
                            <td colspan="3">Belum ada kejadian LED yang dilaporkan perangkat.</td>
                        </tr>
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
            const tbodyLog = document.querySelector('[data-led-log]');

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const urlKontrolLed = window.RAIDAS?.url?.led || '';
            const ambangGelap = Number(window.RAIDAS?.ambang?.gelap_lux ?? 20) || 20;

            let modeAktif = 'otomatis';
            let ledNyala = false;
            let dbRefRaidas = null;
            let terakhirTercatat = null;

            const parseAngka = (raw) => {
                if (raw === null || raw === undefined || raw === '') return null;
                const num = Number(String(raw).trim().replace(',', '.'));
                return Number.isFinite(num) ? num : null;
            };

            const fmtJamSekarang = () => new Date().toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });

            const kelasBadge = (nyala) => (nyala ? 'sf' : 'nt');

            const catatLog = (kejadian, pemicu) => {
                if (!tbodyLog) return;
                const tandaUnik = `${kejadian}|${pemicu}`;
                if (terakhirTercatat === tandaUnik) return;
                terakhirTercatat = tandaUnik;

                const barisKosong = tbodyLog.querySelector('[data-kosong-baris]');
                if (barisKosong) barisKosong.remove();

                const tr = document.createElement('tr');
                const tdWaktu = document.createElement('td');
                const tdKejadian = document.createElement('td');
                const tdPemicu = document.createElement('td');

                tdWaktu.textContent = fmtJamSekarang();
                tdKejadian.textContent = kejadian;
                tdPemicu.textContent = pemicu;

                tr.append(tdWaktu, tdKejadian, tdPemicu);
                tbodyLog.prepend(tr);

                while (tbodyLog.children.length > 30) {
                    tbodyLog.removeChild(tbodyLog.lastElementChild);
                }
            };

            const sinkronModeUi = () => {
                const isAuto = modeAktif === 'otomatis';
                if (btnOtomatis) btnOtomatis.setAttribute('aria-pressed', isAuto ? 'true' : 'false');
                if (btnManual) btnManual.setAttribute('aria-pressed', !isAuto ? 'true' : 'false');
                if (elModeTeks) {
                    elModeTeks.textContent = isAuto
                        ? `Mode Otomatis aktif: LED menyala otomatis jika cahaya < ${ambangGelap} lux.`
                        : 'Mode Manual aktif: status LED dikontrol langsung lewat tombol.';
                }
            };

            const sinkronLedUi = (nyala, pesanStatus = '') => {
                ledNyala = Boolean(nyala);
                const label = ledNyala ? 'Menyala' : 'Mati';

                if (elLedVal) elLedVal.textContent = label;
                if (elBadgeLed) {
                    elBadgeLed.textContent = label;
                    elBadgeLed.classList.remove('sf', 'nt', 'wb', 'db');
                    elBadgeLed.classList.add(kelasBadge(ledNyala));
                }
                if (btnToggle) {
                    btnToggle.textContent = ledNyala ? 'Matikan LED' : 'Nyalakan LED';
                }
                if (elLedStatus && pesanStatus) {
                    elLedStatus.textContent = pesanStatus;
                }
            };

            const kirimKeLaravel = async (nyala, mode) => {
                if (!urlKontrolLed) return false;
                try {
                    const res = await fetch(urlKontrolLed, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            led: nyala ? 'ON' : 'OFF',
                            state: nyala,
                            mode,
                        }),
                    });
                    return res.ok;
                } catch (_) {
                    return false;
                }
            };

            const setStatusLed = async (nyala, pemicu = 'Tombol Manual') => {
                const nilaiCmd = nyala ? 'ON' : 'OFF';
                sinkronLedUi(nyala, `Mengirim perintah ${nilaiCmd} ke Firebase...`);
                catatLog(nyala ? 'LED 3W Menyala' : 'LED 3W Mati', pemicu);

                let fbOk = false;
                let fbErr = '';

                if (dbRefRaidas) {
                    try {
                        await Promise.all([
                            dbRefRaidas.child('kontrol/led').set(nilaiCmd),
                            dbRefRaidas.child('led').set(nilaiCmd),
                        ]);
                        fbOk = true;
                    } catch (err) {
                        fbErr = err?.message || 'gagal menulis ke Firebase';
                    }
                }

                const apiOk = await kirimKeLaravel(nyala, modeAktif);

                if (elLedStatus) {
                    if (fbOk) {
                        elLedStatus.textContent = `Perintah ${nilaiCmd} tersinkron ke RAIDAS/kontrol/led & RAIDAS/led.`;
                    } else if (apiOk) {
                        elLedStatus.textContent = `Perintah ${nilaiCmd} terkirim lewat server RAIDAS.`;
                    } else if (!dbRefRaidas) {
                        elLedStatus.textContent = `Firebase belum aktif; status lokal diatur ke ${nilaiCmd}.`;
                    } else {
                        elLedStatus.textContent = `Gagal kirim ke Firebase: ${fbErr}.`;
                    }
                }
            };

            const evaluasiOtomatis = (luxRaw, statusCahayaRaw) => {
                if (modeAktif !== 'otomatis') return;
                const lux = parseAngka(luxRaw);
                const teksCahaya = String(statusCahayaRaw || '').toLowerCase();
                const gelap = teksCahaya.includes('gelap') || (lux !== null && lux < ambangGelap);

                if (gelap && !ledNyala) {
                    setStatusLed(true, `Otomatis (${lux !== null ? lux + ' lux' : 'Gelap'})`);
                } else if (!gelap && lux !== null && ledNyala) {
                    setStatusLed(false, `Otomatis (${lux} lux / Terang)`);
                }
            };

            if (btnOtomatis) {
                btnOtomatis.addEventListener('click', () => {
                    modeAktif = 'otomatis';
                    sinkronModeUi();
                    catatLog('Mode diubah ke Otomatis', 'Operator');
                });
            }

            if (btnManual) {
                btnManual.addEventListener('click', () => {
                    modeAktif = 'manual';
                    sinkronModeUi();
                    catatLog('Mode diubah ke Manual', 'Operator');
                });
            }

            if (btnToggle) {
                btnToggle.addEventListener('click', () => {
                    modeAktif = 'manual';
                    sinkronModeUi();
                    setStatusLed(!ledNyala, 'Tombol Kontrol LED');
                });
            }

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r || typeof r !== 'object') return;
                evaluasiOtomatis(r.lux ?? r.intensitas_cahaya, r.cahaya ?? r.status_cahaya);
            });

            const sambungkanFirebase = () => {
                const cfg = window.RAIDAS?.firebase || null;
                if (!window.firebase || !cfg || !cfg.databaseURL) {
                    if (elModeTeks) {
                        elModeTeks.textContent = 'Konfigurasi Firebase belum tersedia; kontrol berjalan lokal.';
                    }
                    return;
                }

                try {
                    if (!window.firebase.apps?.length) {
                        window.firebase.initializeApp(cfg);
                    }
                    const db = window.firebase.database();
                    dbRefRaidas = db.ref('RAIDAS');

                    if (elModeTeks) {
                        sinkronModeUi();
                    }

                    dbRefRaidas.on('value', (snap) => {
                        const data = snap.val();
                        if (!data || typeof data !== 'object') return;

                        const pencahayaan = data.pencahayaan || {};
                        const rawLed = data.kontrol?.led ?? data.led ?? pencahayaan.status_lampu;

                        if (rawLed !== undefined && rawLed !== null) {
                            const str = String(rawLed).trim().toLowerCase();
                            const isNyala = str === 'on' || str === 'nyala' || str === 'menyala' || str === '1' || rawLed === true;
                            sinkronLedUi(isNyala, `Sinkron Firebase (${String(rawLed)}).`);
                            catatLog(isNyala ? 'LED 3W Menyala' : 'LED 3W Mati', 'Firebase / Perangkat');
                        }

                        evaluasiOtomatis(pencahayaan.intensitas_cahaya, pencahayaan.status_cahaya);
                    });
                } catch (err) {
                    if (elModeTeks) {
                        elModeTeks.textContent = `Gagal terhubung ke Firebase: ${err?.message || 'cek konfigurasi'}`;
                    }
                }
            };

            sinkronModeUi();
            sinkronLedUi(false, 'Menunggu status LED dari Firebase...');
            sambungkanFirebase();
        });
    </script>
@endsection