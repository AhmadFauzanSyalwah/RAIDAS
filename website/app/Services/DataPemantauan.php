<?php

namespace App\Services;
use App\Models\Pemantauan;
use App\Models\StatusKondisi;
use App\Support\Klasifikasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DataPemantauan
{
    private const RELASI = [
        'dataSensor',
        'gambar.penumpukan',
        'status',
    ];

    /**
     * Mengambil URL publik gambar CNN.
     * URL ini digunakan browser, bukan koneksi internal Docker.
     */
    private function urlGambarCnn(?string $namaFile): ?string
    {
        $namaFile = ltrim(trim((string) $namaFile), '/');

        if ($namaFile === '') {
            return null;
        }

        $baseUrl = rtrim(
            (string) config(
                'raidas.cnn_public_url',
                'http://localhost:8001'
            ),
            '/'
        );

        return $baseUrl . '/uploads/' . $namaFile;
    }

    public function terbaru(): ?array
    {
        $p = Pemantauan::with(self::RELASI)
            ->orderByDesc('waktu_pemantauan')
            ->first();

        return $p ? $this->tampil($p) : null;
    }

    public function terbaruCnn(): ?array
    {
        $base = $this->terbaru() ?? [];

        if (
            ($base['air'] ?? null) === null
            || ($base['keruh'] ?? null) === null
        ) {
            $sensorTerakhir = Pemantauan::with('dataSensor')
                ->whereHas('dataSensor', function ($q) {
                    $q->whereNotNull('ketinggian_air')
                        ->orWhereNotNull('tingkat_kekeruhan')
                        ->orWhereNotNull('nilai_adc_kekeruhan');
                })
                ->orderByDesc('waktu_pemantauan')
                ->first();

            if ($sensorTerakhir?->dataSensor) {
                if (
                    ($base['air'] ?? null) === null
                    && $sensorTerakhir->dataSensor->ketinggian_air !== null
                ) {
                    $base['air'] = $sensorTerakhir->dataSensor->ketinggian_air;

                    $base['level_air'] = Klasifikasi::air(
                        (float) $sensorTerakhir->dataSensor->ketinggian_air
                    );
                }

                if (
                    ($base['keruh'] ?? null) === null
                    && $sensorTerakhir->dataSensor->tingkat_kekeruhan !== null
                ) {
                    $base['keruh'] = $sensorTerakhir->dataSensor->tingkat_kekeruhan;

                    $base['level_keruh'] = Klasifikasi::kekeruhan(
                        (float) $sensorTerakhir->dataSensor->tingkat_kekeruhan
                    );
                }

                if (
                    ($base['nilai_adc'] ?? null) === null
                    && $sensorTerakhir->dataSensor->nilai_adc_kekeruhan !== null
                ) {
                    $base['nilai_adc'] = $sensorTerakhir->dataSensor->nilai_adc_kekeruhan;
                }
            }
        }

        $cnn = DB::table('public.hasil_prediksi_cnn')
            ->orderByDesc('waktu_prediksi')
            ->orderByDesc('id_prediksi')
            ->first();

        if (! $cnn) {
            return $base ?: null;
        }

        $namaFile = ltrim(
            (string) ($cnn->nama_file ?? ''),
            '/'
        );

        // URL publik untuk browser.
        $urlGambar = $this->urlGambarCnn($namaFile)
            ?? ($base['gambar'] ?? null);

        $waktuPrediksi = ! empty($cnn->waktu_prediksi)
            ? Carbon::parse($cnn->waktu_prediksi)
            : ($base['at'] ?? null);

        $kelas = $cnn->kelas ?? null;

        $probBerisiko = isset($cnn->prob_berisiko)
            ? (float) $cnn->prob_berisiko
            : null;

        $confidence = isset($cnn->confidence)
            ? (float) $cnn->confidence
            : ($base['confidence'] ?? null);

        return array_merge($base, [
            'at' => $waktuPrediksi,
            'detik' => $waktuPrediksi?->timestamp,
            'waktu_prediksi' => $waktuPrediksi,
            'kelas' => $kelas,
            'prob_berisiko' => $probBerisiko,
            'confidence' => $confidence,
            'nama_file' => $namaFile !== '' ? $namaFile : null,
            'level_sampah' => $kelas ?? ($base['level_sampah'] ?? null),
            'deteksi' => $kelas ?? ($base['deteksi'] ?? null),
            'sumber' => $cnn->device_id ?? ($base['sumber'] ?? 'kamera_esp32-01'),
            'gambar' => $urlGambar,
            'foto_url' => $urlGambar,
        ]);
    }

    public function riwayat(int $jumlah): Collection
    {
        return Pemantauan::with(self::RELASI)
            ->orderByDesc('waktu_pemantauan')
            ->limit($jumlah)
            ->get()
            ->map(fn ($p) => $this->tampil($p));
    }

    public function riwayatHalaman(
        int $perHalaman,
        ?string $cari,
        ?string $sumber
    ): LengthAwarePaginator {
        $items = collect();

        if (in_array($sumber, [null, '', 'Otomatis', 'Langsung'], true)) {
            $query = Pemantauan::with(self::RELASI)
                ->orderByDesc('waktu_pemantauan');

            if (in_array($sumber, ['Otomatis', 'Langsung'], true)) {
                $query->where('jenis_pemantauan', $sumber);
            }

            $items = $items->concat(
                $query->get()->map(fn ($p) => $this->tampil($p))
            );
        }

        if (in_array($sumber, [null, '', 'kamera_esp32-01'], true)) {
            $cnnRows = DB::table('public.hasil_prediksi_cnn')
                ->orderByDesc('waktu_prediksi')
                ->orderByDesc('id_prediksi')
                ->get()
                ->map(function ($cnn) {
                    $waktu = ! empty($cnn->waktu_prediksi)
                        ? Carbon::parse($cnn->waktu_prediksi)
                        : null;

                    $namaFile = ltrim(
                        (string) ($cnn->nama_file ?? ''),
                        '/'
                    );

                    $urlGambar = $this->urlGambarCnn($namaFile);

                    $kelas = $cnn->kelas ?? null;

                    return [
                        'id' => 'cnn-' . ($cnn->id_prediksi ?? uniqid()),
                        'at' => $waktu,
                        'detik' => $waktu?->timestamp ?? 0,
                        'diterima' => $waktu,
                        'sumber' => $cnn->device_id ?? 'kamera_esp32-01',
                        'air' => null,
                        'jarak_sensor_cm' => null,
                        'status_air' => null,
                        'status_sensor_air' => null,
                        'level_air' => null,
                        'keruh' => null,
                        'nilai_adc' => null,
                        'tegangan_adc' => null,
                        'tegangan_sensor' => null,
                        'status_sensor_keruh' => null,
                        'level_keruh' => null,
                        'lux' => null,
                        'cahaya' => null,
                        'status_cahaya' => null,
                        'status_lampu' => null,
                        'level_sampah' => $kelas,
                        'prob_berisiko' => isset($cnn->prob_berisiko)
                            ? (float) $cnn->prob_berisiko
                            : null,
                        'objek' => null,
                        'deteksi' => $kelas,
                        'confidence' => isset($cnn->confidence)
                            ? (float) $cnn->confidence
                            : null,
                        'status' => null,
                        'keterangan' => null,
                        'gambar' => $urlGambar,
                    ];
                });

            $items = $items->concat($cnnRows);
        }

        if (filled($cari)) {
            $needle = mb_strtolower($cari);

            $items = $items->filter(function ($row) use ($needle) {
                $haystack = implode(' ', array_filter([
                    (string) ($row['sumber'] ?? ''),
                    (string) ($row['status'] ?? ''),
                    (string) ($row['level_sampah'] ?? ''),
                    (string) ($row['deteksi'] ?? ''),
                ]));

                return str_contains(
                    mb_strtolower($haystack),
                    $needle
                );
            });
        }

        $sorted = $items
            ->sortByDesc(fn ($row) => $row['detik'] ?? 0)
            ->values();

        $halaman = Paginator::resolveCurrentPage();

        $slice = $sorted
            ->slice(($halaman - 1) * $perHalaman, $perHalaman)
            ->values();

        return new Paginator(
            $slice,
            $sorted->count(),
            $perHalaman,
            $halaman,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => request()->query(),
            ]
        );
    }

    /**
     * Data grafik 24 jam terakhir
     * dengan fallback histori terakhir bila rentang 24 jam kosong.
     */
    public function deret24Jam(): array
    {
        $rows = Pemantauan::query()
            ->leftJoin(
                'data_sensor',
                'data_sensor.id_pemantauan',
                '=',
                'pemantauan.id_pemantauan'
            )
            ->where(
                'pemantauan.waktu_pemantauan',
                '>=',
                now()->subHours(24)
            )
            ->orderBy('pemantauan.waktu_pemantauan')
            ->get([
                'pemantauan.waktu_pemantauan',
                'data_sensor.ketinggian_air',
                'data_sensor.tingkat_kekeruhan',
                'data_sensor.pencahayaan',
                'data_sensor.nilai_adc_kekeruhan',
            ]);

        if ($rows->isEmpty()) {
            $rows = Pemantauan::query()
                ->leftJoin(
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
                    'data_sensor.pencahayaan',
                    'data_sensor.nilai_adc_kekeruhan',
                ])
                ->reverse()
                ->values();
        }

        return $rows
            ->map(fn ($r) => [
                't' => Carbon::parse(
                    $r->waktu_pemantauan
                )->timestamp,

                'air' => $r->ketinggian_air === null
                    ? null
                    : (float) $r->ketinggian_air,

                'keruh' => $r->tingkat_kekeruhan === null
                    ? null
                    : (float) $r->tingkat_kekeruhan,

                'adc' => $r->nilai_adc_kekeruhan === null
                    ? null
                    : (int) $r->nilai_adc_kekeruhan,

                'lux' => $r->pencahayaan === null
                    ? null
                    : (float) $r->pencahayaan,
            ])
            ->all();
    }

    /**
     * Kejadian Netral/Bahaya dan satu entri Aman
     * ketika kondisi kembali pulih.
     */
    public function peringatan(int $batas = 30): Collection
    {
        $cnnTerbaru = $this->terbaruCnn();

        $baris = StatusKondisi::with([
            'pemantauan.dataSensor',
            'pemantauan.gambar.penumpukan',
            'pemantauan.status',
        ])
            ->orderByDesc('waktu_status')
            ->limit(100)
            ->get();

        return $baris
            ->filter(function ($s, $i) use ($baris) {
                $sebelumnya = $baris[$i + 1]->status_kondisi ?? 'Aman';

                return $s->status_kondisi !== 'Aman'
                    || $sebelumnya !== 'Aman';
            })
            ->take($batas)
            ->map(function ($s) use ($cnnTerbaru) {
                if (! $s->pemantauan) {
                    return null;
                }

                $item = $this->tampil($s->pemantauan);

                if (
                    empty($item['gambar'])
                    && ! empty($cnnTerbaru['gambar'])
                ) {
                    $item['gambar'] = $cnnTerbaru['gambar'];
                    $item['detik'] = $cnnTerbaru['detik'] ?? $item['detik'];
                }

                if (
                    empty($item['level_sampah'])
                    || $item['level_sampah'] === 'Belum dianalisis'
                ) {
                    $item['level_sampah'] = $cnnTerbaru['kelas']
                        ?? (
                            isset($cnnTerbaru['prob_berisiko'])
                                ? number_format(
                                    (float) $cnnTerbaru['prob_berisiko'] * 100,
                                    1,
                                    ',',
                                    ''
                                ) . '%'
                                : ($item['level_sampah'] ?? 'Belum dianalisis')
                        );
                }

                return $item;
            })
            ->filter()
            ->values();
    }

    /**
     * Menyusun data pemantauan untuk halaman dashboard.
     */
    public function tampil(Pemantauan $p): array
    {
        $sensor = $p->dataSensor;
        $penumpukan = $p->gambar?->penumpukan;

        $air = $sensor?->ketinggian_air;
        $jarak = $sensor?->jarak_sensor_cm;

        $keruh = $sensor?->tingkat_kekeruhan;
        $adc = $sensor?->nilai_adc_kekeruhan;
        $teganganAdc = $sensor?->tegangan_adc_kekeruhan;
        $teganganSensor = $sensor?->tegangan_sensor_kekeruhan;

        $lux = $sensor?->pencahayaan;

        $waktu = $p->waktu_pemantauan
            ? Carbon::parse($p->waktu_pemantauan)
            : null;

        return [
            // Informasi pemantauan
            'id' => $p->id_pemantauan,
            'at' => $waktu,
            'detik' => $waktu?->timestamp,
            'diterima' => $p->waktu_diterima,
            'sumber' => $p->jenis_pemantauan,

            // Sensor ketinggian air
            'air' => $air,
            'jarak_sensor_cm' => $jarak,
            'status_air' => $sensor?->status_air,
            'status_sensor_air' => $sensor?->status_sensor_ketinggian_air,

            'level_air' => $air === null
                ? null
                : Klasifikasi::air((float) $air),

            // Sensor kekeruhan
            'keruh' => $keruh,
            'nilai_adc' => $adc,
            'tegangan_adc' => $teganganAdc,
            'tegangan_sensor' => $teganganSensor,
            'status_sensor_keruh' => $sensor?->status_sensor_kekeruhan,

            'level_keruh' => $keruh === null
                ? null
                : Klasifikasi::kekeruhan((float) $keruh),

            // Sensor pencahayaan
            'lux' => $lux,

            'cahaya' => $lux === null
                ? null
                : Klasifikasi::cahaya((float) $lux),

            'status_cahaya' => $sensor?->status_cahaya,
            'status_lampu' => $sensor?->status_lampu,

            // Deteksi penumpukan sampah
            'level_sampah' => $penumpukan?->tingkat_penumpukan,
            'objek' => $penumpukan?->jumlah_objek,
            'deteksi' => $penumpukan?->hasil_deteksi,
            'confidence' => $penumpukan?->confidence,

            // Status keseluruhan
            'status' => $p->status?->status_kondisi,
            'keterangan' => $p->status?->keterangan,

            // Gambar
            'gambar' => $p->gambar?->url,
        ];
    }
}
