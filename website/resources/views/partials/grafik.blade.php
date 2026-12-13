<div class="beranda-grafik-blok" data-grafik-blok>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px">
        <span class="s" style="font-size:13.5px" data-status-simpan-grafik>
            Riwayat grafik harian ({{ \Illuminate\Support\Carbon::now()->locale('id')->translatedFormat('l, d M Y') }}) tersimpan otomatis di browser
        </span>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('riwayat.grafik') }}" class="btn">
                Lihat Riwayat Grafik
            </a>
            <button type="button" class="btn d" data-reset-grafik>
                Reset Grafik
            </button>
        </div>
    </div>

    <div class="chart" data-grafik>
        <div class="s" style="margin-bottom:8px">
            Skala tiap garis dihitung sendiri, jadi bandingkan pola perubahan, bukan tinggi garis.
        </div>

        <div data-grafik-area></div>

        <div class="ax" data-grafik-sumbu hidden>
            <span data-sumbu="awal"></span>
            <span>sekarang</span>
        </div>

        <div class="lg1">
            <span class="key-a" data-legenda="air">
                Ketinggian air (cm)
            </span>

            <span class="key-b" data-legenda="keruh">
                Nilai ADC
            </span>
        </div>

        <p class="empty" data-grafik-kosong hidden>
            <b>Belum ada pembacaan hari ini.</b>
            Grafik akan terisi ketika tersedia data sensor numerik.
        </p>

        <script type="application/json" data-grafik-data>@json($deret)</script>
    </div>
</div>

<script>
    (() => {
        const getHariKey = () => {
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        };

        const HARI_INI = getHariKey();
        const KUNCI_SIMPAN = 'raidas_grafik_harian_' + HARI_INI;
        const MAKS_TITIK = 1440;

        const normalisasiWaktu = (t) => {
            const num = Number(t);
            if (!Number.isFinite(num)) return null;
            return num > 1e11 ? Math.floor(num / 1000) : num;
        };

        const normalisasiAngka = (val) => {
            if (val === null || val === undefined || val === '') return null;
            const num = Number(val);
            return Number.isFinite(num) ? num : null;
        };

        const isHariIni = (ts) => {
            const d = new Date(ts * 1000);
            const k = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            return k === HARI_INI;
        };

        const normalisasiItem = (item) => {
            if (!item || typeof item !== 'object') return null;
            const t = normalisasiWaktu(item.t ?? item.at ?? item.timestamp);
            if (!Number.isFinite(t) || !isHariIni(t)) return null;

            return {
                t,
                air: normalisasiAngka(item.air ?? item.water),
                adc: normalisasiAngka(item.adc ?? item.turb ?? item.keruh),
            };
        };

        const bacaLokal = () => {
            try {
                const raw = localStorage.getItem(KUNCI_SIMPAN);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed.map(normalisasiItem).filter(Boolean) : [];
            } catch (_) {
                return [];
            }
        };

        const tulisLokal = (daftar) => {
            try {
                localStorage.setItem(KUNCI_SIMPAN, JSON.stringify(daftar.slice(-MAKS_TITIK)));
            } catch (_) {}
        };

        const gabungData = (dataServer, dataLokal) => {
            const semua = [...dataServer, ...dataLokal].sort((a, b) => a.t - b.t);
            const unik = [];

            for (const titik of semua) {
                const terakhir = unik[unik.length - 1];
                if (terakhir && Math.floor(titik.t / 60) === Math.floor(terakhir.t / 60)) {
                    unik[unik.length - 1] = {
                        t: titik.t,
                        air: titik.air ?? terakhir.air,
                        adc: titik.adc ?? terakhir.adc,
                    };
                } else {
                    unik.push(titik);
                }
            }

            return unik.slice(-MAKS_TITIK);
        };

        const blokAwal = document.querySelector('[data-grafik-blok]');
        const skripAwal = blokAwal?.querySelector('[data-grafik-data]');
        let dataServer = [];
        try {
            const parsedServer = skripAwal ? JSON.parse(skripAwal.textContent || '[]') : [];
            dataServer = Array.isArray(parsedServer) ? parsedServer.map(normalisasiItem).filter(Boolean) : [];
        } catch (_) {
            dataServer = [];
        }

        let riwayat = gabungData(dataServer, bacaLokal());
        tulisLokal(riwayat);
        if (skripAwal) {
            skripAwal.textContent = JSON.stringify(riwayat);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const blok = document.querySelector('[data-grafik-blok]');
            if (!blok) return;

            const skripData = blok.querySelector('[data-grafik-data]');
            const btnReset = blok.querySelector('[data-reset-grafik]');
            const labelStatus = blok.querySelector('[data-status-simpan-grafik]');

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r) return;

                const baru = normalisasiItem({
                    t: r.t ?? r.at ?? Math.floor(Date.now() / 1000),
                    air: r.air ?? r.water,
                    adc: r.adc ?? r.turb ?? r.keruh,
                });
                if (!baru) return;

                riwayat = gabungData(riwayat, [baru]);
                tulisLokal(riwayat);
            });

            if (btnReset) {
                btnReset.addEventListener('click', () => {
                    try {
                        localStorage.removeItem(KUNCI_SIMPAN);
                    } catch (_) {}
                    riwayat = [...dataServer];
                    tulisLokal(riwayat);
                    if (skripData) {
                        skripData.textContent = JSON.stringify(riwayat);
                    }
                    if (labelStatus) {
                        labelStatus.textContent = 'Riwayat grafik lokal telah direset';
                    }
                    window.location.reload();
                });
            }
        });
    })();
</script>