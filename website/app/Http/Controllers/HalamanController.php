<?php

namespace App\Http\Controllers;

use App\Models\Pemantauan;
use App\Models\PerangkatIot;
use App\Services\DataPemantauan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HalamanController extends Controller
{
    public function __construct(private DataPemantauan $data) {}

    private function ekstrakAngka(mixed $sumber, array $kandidatKey): ?float
    {
        if (is_array($sumber)) {
            foreach ($kandidatKey as $key) {
                if (
                    array_key_exists($key, $sumber)
                    && $sumber[$key] !== null
                    && is_numeric($sumber[$key])
                ) {
                    return (float) $sumber[$key];
                }
            }
        } elseif (is_object($sumber)) {
            foreach ($kandidatKey as $key) {
                if (
                    isset($sumber->{$key})
                    && $sumber->{$key} !== null
                    && is_numeric($sumber->{$key})
                ) {
                    return (float) $sumber->{$key};
                }
            }
        }

        return null;
    }

    private function ekstrakTimestamp(mixed $waktu, int $fallbackDetik): int
    {
        if ($waktu instanceof Carbon) {
            return $waktu->timestamp;
        }

        if (is_numeric($waktu) && (int) $waktu > 0) {
            $ts = (int) $waktu;

            // Jika timestamp dalam milidetik (13 digit), ubah ke detik.
            return $ts > 9999999999
                ? (int) floor($ts / 1000)
                : $ts;
        }

        if (is_string($waktu) && trim($waktu) !== '') {
            try {
                return Carbon::parse($waktu)->timestamp;
            } catch (\Throwable) {
                return $fallbackDetik;
            }
        }

        return $fallbackDetik;
    }

    public function beranda(): View
    {
        // Gunakan URL publik untuk gambar yang dibuka browser.
        // Jangan gunakan nama container Docker di browser.
        $baseUrl = rtrim(
            (string) config('raidas.cnn_public_url', 'http://localhost:8001'),
            '/'
        );

        $riwayatKamera = DB::table('public.hasil_prediksi_cnn')
            ->orderByDesc('waktu_prediksi')
            ->orderByDesc('id_prediksi')
            ->limit(6)
            ->get()
            ->map(function ($cnn) use ($baseUrl) {
                $waktu = ! empty($cnn->waktu_prediksi)
                    ? Carbon::parse($cnn->waktu_prediksi)
                    : now();

                $namaFile = ltrim(
                    (string) ($cnn->nama_file ?? ''),
                    '/'
                );

                $urlGambar = $namaFile !== ''
                    ? $baseUrl . '/uploads/' . $namaFile
                    : null;

                $kelas = $cnn->kelas ?? null;

                $conf = isset($cnn->confidence)
                    ? number_format(
                        (float) $cnn->confidence
                            * (abs((float) $cnn->confidence) <= 1 ? 100 : 1),
                        1,
                        ',',
                        ''
                    ) . '%'
                    : null;

                return [
                    'id_prediksi' => $cnn->id_prediksi ?? null,
                    'waktu' => $waktu,
                    'sumber' => $cnn->device_id ?? 'kamera_esp32-01',
                    'kelas' => $kelas
                        ? strtoupper((string) $kelas)
                        : 'Belum dianalisis',
                    'confidence' => $conf,
                    'prob_berisiko' => isset($cnn->prob_berisiko)
                        ? number_format(
                            (float) $cnn->prob_berisiko * 100,
                            1,
                            ',',
                            ''
                        ) . '%'
                        : null,
                    'nama_file' => $namaFile !== '' ? $namaFile : null,
                    'gambar' => $urlGambar,
                ];
            });

        $terbaru = $this->data->terbaruCnn();
        $rawDeret = $this->data->deret24Jam();

        $deret = [];

        if (is_array($rawDeret) && ! empty($rawDeret)) {
            foreach ($rawDeret as $idx => $item) {
                $ts = $this->ekstrakTimestamp(
                    is_array($item)
                        ? ($item['t'] ?? ($item['waktu'] ?? ($item['at'] ?? null)))
                        : ($item->t ?? ($item->waktu_pemantauan ?? null)),
                    now()->subMinutes(
                        (count($rawDeret) - $idx) * 15
                    )->timestamp
                );

                $deret[] = [
                    't' => $ts,
                    'air' => $this->ekstrakAngka(
                        $item,
                        [
                            'air',
                            'ketinggian_air',
                            'tinggi_air_cm',
                            'ketinggian_air_cm',
                        ]
                    ),
                    'keruh' => $this->ekstrakAngka(
                        $item,
                        [
                            'keruh',
                            'tingkat_kekeruhan',
                            'kekeruhan_ntu',
                            'ntu',
                        ]
                    ),
                ];
            }
        }

        if (empty($deret)) {
            $rows = Pemantauan::query()
                ->join(
                    'data_sensor',
                    'data_sensor.id_pemantauan',
                    '=',
                    'pemantauan.id_pemantauan'
                )
                ->orderByDesc('pemantauan.waktu_pemantauan')
                ->limit(20)
                ->get([
                    'pemantauan.waktu_pemantauan',
                    'data_sensor.ketinggian_air',
                    'data_sensor.tingkat_kekeruhan',
                ])
                ->reverse()
                ->values();

            foreach ($rows as $idx => $r) {
                $deret[] = [
                    't' => $this->ekstrakTimestamp(
                        $r->waktu_pemantauan ?? null,
                        now()->subMinutes(
                            ($rows->count() - $idx) * 15
                        )->timestamp
                    ),
                    'air' => $this->ekstrakAngka(
                        $r,
                        ['ketinggian_air', 'air']
                    ),
                    'keruh' => $this->ekstrakAngka(
                        $r,
                        ['tingkat_kekeruhan', 'keruh']
                    ),
                ];
            }
        }

        $airTerbaru = $this->ekstrakAngka(
            $terbaru,
            [
                'air',
                'ketinggian_air',
                'tinggi_air_cm',
                'ketinggian_air_cm',
            ]
        );

        $keruhTerbaru = $this->ekstrakAngka(
            $terbaru,
            [
                'keruh',
                'tingkat_kekeruhan',
                'kekeruhan_ntu',
                'ntu',
            ]
        );

        if (
            empty($deret)
            && ($airTerbaru !== null || $keruhTerbaru !== null)
        ) {
            $waktuTerbaru = is_array($terbaru)
                ? ($terbaru['at'] ?? ($terbaru['waktu_prediksi'] ?? now()))
                : now();

            $deret[] = [
                't' => $this->ekstrakTimestamp(
                    $waktuTerbaru,
                    now()->timestamp
                ),
                'air' => $airTerbaru,
                'keruh' => $keruhTerbaru,
            ];
        } elseif (! empty($deret)) {
            $idxTerakhir = count($deret) - 1;

            if (
                $deret[$idxTerakhir]['air'] === null
                && $airTerbaru !== null
            ) {
                $deret[$idxTerakhir]['air'] = $airTerbaru;
            }

            if (
                $deret[$idxTerakhir]['keruh'] === null
                && $keruhTerbaru !== null
            ) {
                $deret[$idxTerakhir]['keruh'] = $keruhTerbaru;
            }
        }

        return view('beranda', [
            'terbaru' => $terbaru,
            'riwayat' => $this->data->riwayat(6),
            'riwayatKamera' => $riwayatKamera,
            'deret' => $deret,
        ]);
    }

    public function pratinjau(): View
    {
        return view('beranda.pratinjau', [
            'terbaru' => $this->data->terbaruCnn(),
            'deret' => $this->data->deret24Jam(),
        ]);
    }

    public function visual(): View
    {
        return view('beranda.visual', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function air(): View
    {
        return view('air.ketinggian', [
            'terbaru' => $this->data->terbaruCnn(),
            'deret' => $this->data->deret24Jam(),
        ]);
    }

    public function kekeruhanAir(): View
    {
        return view('air.kekeruhan', [
            'terbaru' => $this->data->terbaru(),
            'deret' => $this->data->deret24Jam(),
        ]);
    }

    public function cahaya(): View
    {
        return view('cahaya.cahaya', [
            'terbaru' => $this->data->terbaru(),
        ]);
    }

    public function led(): View
    {
        $aktivitasLed = DB::table('aktivitas_led')
            ->orderByDesc('waktu_aktivitas')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('cahaya.led', [
            'aktivitasLed' => $aktivitasLed,
        ]);
    }

    public function kamera(): View
    {
        return view('kamera.visual', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function ambilKamera(): View
    {
        return view('kamera.ambil', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function penumpukan(): View
    {
        return view('kamera.penumpukan', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function peringatan(): View
    {
        return view('beranda.peringatan', [
            'peringatan' => $this->data->peringatan(),
        ]);
    }

    public function riwayat(Request $request): View
    {
        $cari = trim((string) $request->query('q'));

        return view('riwayat.pemantauan', [
            'riwayat' => $this->data->riwayatHalaman(
                15,
                $cari,
                $request->query('sumber')
            ),
            'cari' => $cari,
            'sumber' => $request->query('sumber'),
        ]);
    }

    public function waktuPencatatan(Request $request): View
    {
        $cari = trim((string) $request->query('q'));

        return view('riwayat.waktu', [
            'riwayat' => $this->data->riwayatHalaman(
                15,
                $cari,
                $request->query('sumber')
            ),
            'terbaru' => $this->data->terbaru(),
            'cari' => $cari,
            'sumber' => $request->query('sumber'),
        ]);
    }

    public function riwayatGrafik(Request $request): View
    {
        // Ambil daftar tanggal unik yang memiliki data pemantauan (30 hari terakhir)
        $daftarTanggal = Pemantauan::query()
            ->selectRaw('DATE(waktu_pemantauan) as tanggal')
            ->whereNotNull('waktu_pemantauan')
            ->groupByRaw('DATE(waktu_pemantauan)')
            ->orderByDesc('tanggal')
            ->limit(30)
            ->pluck('tanggal')
            ->map(fn ($tgl) => Carbon::parse($tgl)->toDateString())
            ->values()
            ->all();

        $hariIni = now()->toDateString();
        if (! in_array($hariIni, $daftarTanggal, true)) {
            array_unshift($daftarTanggal, $hariIni);
        }

        // Tanggal yang dipilih user (default: hari ini)
        $tanggalDipilih = (string) $request->query('tanggal', $hariIni);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalDipilih)) {
            $tanggalDipilih = $hariIni;
        }
        if (! in_array($tanggalDipilih, $daftarTanggal, true)) {
            array_unshift($daftarTanggal, $tanggalDipilih);
        }

        // Ambil data sensor untuk tanggal yang dipilih
        $rows = Pemantauan::query()
            ->join('data_sensor', 'data_sensor.id_pemantauan', '=', 'pemantauan.id_pemantauan')
            ->whereDate('pemantauan.waktu_pemantauan', $tanggalDipilih)
            ->orderBy('pemantauan.waktu_pemantauan')
            ->get([
                'pemantauan.waktu_pemantauan',
                'data_sensor.ketinggian_air',
                'data_sensor.tingkat_kekeruhan',
            ]);

        $deretHarian = [];
        foreach ($rows as $idx => $r) {
            $deretHarian[] = [
                't' => $this->ekstrakTimestamp(
                    $r->waktu_pemantauan ?? null,
                    Carbon::parse($tanggalDipilih)->startOfDay()->addMinutes($idx)->timestamp
                ),
                'air' => $this->ekstrakAngka($r, ['ketinggian_air', 'air']),
                'adc' => $this->ekstrakAngka($r, ['tingkat_kekeruhan', 'keruh', 'adc']),
            ];
        }

        // Format daftar hari untuk dropdown UI
        $opsiHari = collect($daftarTanggal)->map(function ($tgl) use ($hariIni) {
            $c = Carbon::parse($tgl)->locale('id');
            $label = $c->translatedFormat('l, d M Y');
            if ($tgl === $hariIni) {
                $label .= ' (Hari Ini)';
            }

            return [
                'tanggal' => $tgl,
                'label' => $label,
            ];
        })->all();

        return view('riwayat.grafik', [
            'deretHarian' => $deretHarian,
            'tanggalDipilih' => $tanggalDipilih,
            'hariIni' => $hariIni,
            'opsiHari' => $opsiHari,
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function perangkat(): View
    {
        return view('perangkat.status', [
            'perangkat' => PerangkatIot::orderBy('id_perangkat')->get(),
            'terbaru' => $this->data->terbaru(),
        ]);
    }

    public function konektivitas(): View
    {
        return view('perangkat.konektivitas', [
            'perangkat' => PerangkatIot::orderBy('id_perangkat')->get(),
            'terbaru' => $this->data->terbaru(),
        ]);
    }

    public function pengaturan(): View
    {
        return view('pengaturan.interval');
    }

    public function pengguna(): View
    {
        return view('pengaturan.pengguna');
    }
}
