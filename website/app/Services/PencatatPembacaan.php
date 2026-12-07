<?php

namespace App\Services;

use App\Models\DataSensor;
use App\Models\Gambar;
use App\Models\Pemantauan;
use App\Models\PenumpukanSampah;
use App\Models\PerangkatIot;
use App\Models\PermintaanGambar;
use App\Models\StatusKondisi;
use App\Support\Klasifikasi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PencatatPembacaan
{
    /**
     * Memeriksa apakah payload Firebase sama dengan data terakhir.
     */
    public function sudahAdaPayload(
        PerangkatIot $perangkat,
        array $data
    ): bool {
        $terakhir = DB::table('data_sensor as ds')
            ->join(
                'pemantauan as p',
                'p.id_pemantauan',
                '=',
                'ds.id_pemantauan'
            )
            ->where('p.id_perangkat', $perangkat->id_perangkat)
            ->orderByDesc('ds.id_data')
            ->value('ds.data_firebase');

        if ($terakhir === null) {
            return false;
        }

        $dataLama = is_array($terakhir)
            ? $terakhir
            : json_decode($terakhir, true);

        if (! is_array($dataLama)) {
            return false;
        }

        return $this->hashPayload($dataLama)
            === $this->hashPayload($data);
    }

    /**
     * Membuat hash payload dengan urutan key yang konsisten.
     */
    private function hashPayload(array $data): string
    {
        $normalisasi = function (array $nilai) use (&$normalisasi): array {
            foreach ($nilai as &$item) {
                if (is_array($item)) {
                    $item = $normalisasi($item);
                }
            }

            unset($item);

            if (! array_is_list($nilai)) {
                ksort($nilai);
            }

            return $nilai;
        };

        return hash(
            'sha256',
            json_encode(
                $normalisasi($data),
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
        );
    }

    /**
     * Menyimpan pembacaan sensor dari Firebase.
     */
    public function simpan(
        PerangkatIot $perangkat,
        array $data
    ): ?Pemantauan {
        $airData = $data['ketinggian_air'] ?? [];
        $keruhData = $data['kekeruhan_air'] ?? [];
        $cahayaData = $data['pencahayaan'] ?? [];

        if (
            ! is_array($airData) ||
            ! is_array($keruhData) ||
            ! is_array($cahayaData)
        ) {
            return null;
        }

        $air = $this->angka(
            $airData['tinggi_air_cm']
                ?? $airData['ketinggian_air_cm']
                ?? null
        );

        $jarak = $this->angka(
            $airData['jarak_sensor_cm'] ?? null
        );

        $adc = $this->angka(
            $keruhData['nilai_adc'] ?? null
        );

        $teganganAdc = $this->angka(
            $keruhData['tegangan_adc'] ?? null
        );

        $teganganSensor = $this->angka(
            $keruhData['tegangan_sensor'] ?? null
        );

        $ntu = $this->angka(
            $keruhData['nilai_ntu']
                ?? $keruhData['ntu']
                ?? $data['turbidity_ntu']
                ?? null
        );

        $lux = $this->angka(
            $cahayaData['intensitas_cahaya'] ?? null
        );

        if (
            $air === null &&
            $jarak === null &&
            $adc === null &&
            $teganganAdc === null &&
            $teganganSensor === null &&
            $ntu === null &&
            $lux === null
        ) {
            return null;
        }

        return DB::transaction(function () use (
            $perangkat,
            $data,
            $airData,
            $keruhData,
            $cahayaData,
            $air,
            $jarak,
            $adc,
            $teganganAdc,
            $teganganSensor,
            $ntu,
            $lux
        ) {
            // Kunci perangkat agar pembacaan dari perangkat
            // yang sama tidak memproses status secara bersamaan.
            PerangkatIot::query()
                ->where(
                    'id_perangkat',
                    $perangkat->id_perangkat
                )
                ->lockForUpdate()
                ->first();

            $waktu = Carbon::now(config('app.timezone'));

            /*
             * Ambil status terakhir perangkat.
             * Dipakai untuk deduplikasi notifikasi status.
             */
            $statusSebelumnya = StatusKondisi::query()
                ->join(
                    'pemantauan',
                    'pemantauan.id_pemantauan',
                    '=',
                    'status_kondisi.id_pemantauan'
                )
                ->where(
                    'pemantauan.id_perangkat',
                    $perangkat->id_perangkat
                )
                ->orderByDesc('status_kondisi.id_status')
                ->value('status_kondisi.status_kondisi');

            $permintaan = isset($data['request_id'])
                ? PermintaanGambar::find((int) $data['request_id'])
                : null;

            $pemantauan = Pemantauan::create([
                'waktu_pemantauan' => $waktu,
                'waktu_diterima' => $waktu,
                'jenis_pemantauan' => $permintaan
                    ? 'Langsung'
                    : 'Otomatis',
                'id_perangkat' => $perangkat->id_perangkat,
                'id_permintaan' => $permintaan?->id_permintaan,
            ]);

            $permintaan?->update([
                'status_permintaan' => 'selesai',
            ]);

            DataSensor::create([
                'ketinggian_air' => $air,
                'tingkat_kekeruhan' => $ntu,
                'pencahayaan' => $lux,

                'jarak_sensor_cm' => $jarak,

                'nilai_adc_kekeruhan' => $adc !== null
                    ? (int) round($adc)
                    : null,

                'tegangan_adc_kekeruhan' => $teganganAdc,
                'tegangan_sensor_kekeruhan' => $teganganSensor,

                'status_air' => $airData['status_air'] ?? null,

                'status_sensor_ketinggian_air' =>
                    $airData['status_sensor'] ?? null,

                'status_sensor_kekeruhan' =>
                    $keruhData['status_sensor'] ?? null,

                'status_cahaya' =>
                    $cahayaData['status_cahaya'] ?? null,

                'status_lampu' =>
                    $cahayaData['status_lampu'] ?? null,

                'data_firebase' => json_encode(
                    $data,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),

                'id_pemantauan' => $pemantauan->id_pemantauan,
            ]);

            /*
             * Penyimpanan gambar dan CNN.
             */
            $penumpukan = null;

            $path = isset($data['image']) && is_string($data['image'])
                ? $this->simpanGambar($data['image'], $waktu)
                : null;

            if ($path) {
                $gambar = Gambar::create([
                    'waktu_pengambilan' => $waktu,
                    'path_gambar' => $path,
                    'sumber_pengambilan' => 'Kamera OV3660',
                    'id_pemantauan' => $pemantauan->id_pemantauan,
                ]);

                $yolo = $data['yolo'] ?? null;

                if (
                    is_array($yolo) &&
                    isset($yolo['coverage_pct']) &&
                    is_numeric($yolo['coverage_pct'])
                ) {
                    $penumpukan = PenumpukanSampah::create([
                        'jumlah_objek' => (int) ($yolo['objects'] ?? 0),

                        'tingkat_penumpukan' => Klasifikasi::sampah(
                            (float) $yolo['coverage_pct']
                        ),

                        'hasil_deteksi' => (string) (
                            $yolo['detections'] ?? ''
                        ),

                        'confidence' => isset($yolo['confidence'])
                            ? (float) $yolo['confidence']
                            : null,

                        'id_gambar' => $gambar->id_gambar,
                    ]);
                }
            }

            /*
             * Klasifikasi kondisi.
             */
            if ($air !== null && $ntu !== null) {
                $status = Klasifikasi::keseluruhan(
                    Klasifikasi::air($air),
                    Klasifikasi::kekeruhan($ntu),
                    $penumpukan?->tingkat_penumpukan
                );

                $keterangan = $this->keterangan(
                    $status,
                    $air,
                    $ntu,
                    $penumpukan?->tingkat_penumpukan
                );
            } else {
                $status = 'Belum lengkap';

                $keterangan = $this->keteranganFirebase(
                    $airData,
                    $keruhData,
                    $cahayaData
                );
            }

            // Status yang boleh menghasilkan notifikasi.
            $statusNotifikasi = [
                'Aman',
                'Siaga',
                'Bahaya',
            ];

            // Ambil status valid terakhir dari perangkat yang sama.
            // Status Belum lengkap tidak dihitung sebagai perubahan.
            $statusSebelumnya = DB::table('status_kondisi as sk')
                ->join(
                    'pemantauan as p',
                    'p.id_pemantauan',
                    '=',
                    'sk.id_pemantauan'
                )
                ->where(
                    'p.id_perangkat',
                    $perangkat->id_perangkat
                )
                ->where(
                    'p.id_pemantauan',
                    '!=',
                    $pemantauan->id_pemantauan
                )
                ->whereIn(
                    'sk.status_kondisi',
                    $statusNotifikasi
                )
                ->orderByDesc('p.waktu_pemantauan')
                ->orderByDesc('p.id_pemantauan')
                ->value('sk.status_kondisi');

            // Simpan status kondisi terbaru.
            StatusKondisi::create([
                'waktu_status' => $waktu,
                'status_kondisi' => $status,
                'keterangan' => $keterangan,
                'id_pemantauan' => $pemantauan->id_pemantauan,
                'id_penumpukan' => $penumpukan?->id_penumpukan,
            ]);

<<<<<<< HEAD
            // Kirim notifikasi hanya ketika status valid berubah.
            if (
                in_array($status, $statusNotifikasi, true) &&
                $status !== $statusSebelumnya
            ) {
                DB::afterCommit(function () use (
                    $status,
                    $keterangan
                ) {
                    app(NotifikasiFcmService::class)
                        ->kirimPerubahanStatus(
                            $status,
                            $keterangan
                        );
                });
            }

            // Firmware menggunakan ON/OFF.
            // Tetap mendukung format MENYALA/MATI.
=======
            /*
             * Notifikasi status.
             *
             * Belum lengkap diberitahukan ketika pertama masuk
             * kondisi tersebut.
             *
             * Status normal hanya diberitahukan saat berubah.
             */
            if (
                $status === 'Belum lengkap' &&
                $statusSebelumnya !== 'Belum lengkap'
            ) {
                $this->jadwalkanNotifikasi(
                    'Data RAIDAS belum lengkap',
                    $keterangan,
                    [
                        'type' => 'status_incomplete',
                        'status' => $status,
                        'pemantauan_id' =>
                            (string) $pemantauan->id_pemantauan,
                    ]
                );
            } elseif (
                in_array(
                    $status,
                    ['Aman', 'Siaga', 'Bahaya'],
                    true
                ) &&
                $status !== $statusSebelumnya
            ) {
                $this->jadwalkanNotifikasi(
                    'Status RAIDAS berubah: ' . $status,
                    $keterangan,
                    [
                        'type' => 'status_change',
                        'previous_status' =>
                            (string) ($statusSebelumnya ?? ''),
                        'status' => $status,
                        'pemantauan_id' =>
                            (string) $pemantauan->id_pemantauan,
                    ]
                );
            }

            /*
             * Notifikasi capture hanya jika gambar berhasil
             * disimpan/direferensikan dan record gambar dibuat.
             */
            if ($path) {
                $this->jadwalkanNotifikasi(
                    $permintaan
                        ? 'Pengambilan gambar manual berhasil'
                        : 'Pengambilan gambar otomatis berhasil',
                    'Gambar berhasil disimpan. Status: ' . $status,
                    [
                        'type' => 'capture',
                        'capture_type' =>
                            $permintaan ? 'manual' : 'automatic',
                        'status' => $status,
                        'pemantauan_id' =>
                            (string) $pemantauan->id_pemantauan,
                    ]
                );
            }

            /*
             * Status lampu dan perangkat tetap menggunakan
             * mekanisme lama.
             */
>>>>>>> 4d9cfec (mengatur pencatatan pembacaan)
            $statusLampu = strtoupper(
                trim((string) ($cahayaData['status_lampu'] ?? ''))
            );

            $ledMenyala = in_array(
                $statusLampu,
                ['ON', 'MENYALA'],
                true
            );

            $this->perbaruiStatusPerangkat(
                (bool) $path,
                $ledMenyala
            );

            return $pemantauan;
        });
    }

    /**
     * Menjadwalkan FCM hanya setelah transaksi berhasil commit.
     */
    private function jadwalkanNotifikasi(
        string $judul,
        string $isi,
        array $payload
    ): void {
        DB::afterCommit(function () use ($judul, $isi, $payload) {
            app(NotifikasiFcm::class)->kirim(
                $judul,
                $isi,
                $payload
            );
        });
    }

    /**
     * Memeriksa status keaktifan perangkat.
     */
    public function tandaiTidakAktif(
        PerangkatIot $perangkat,
        int $intervalMenit
    ): void {
        $terakhir = Pemantauan::where(
            'id_perangkat',
            $perangkat->id_perangkat
        )->max('waktu_diterima');

        if (
            $terakhir &&
            Carbon::parse($terakhir)->lt(
                now()->subMinutes((int) ($intervalMenit * 2.5))
            )
        ) {
            PerangkatIot::query()->update([
                'status_perangkat' => 'Tidak aktif',
            ]);
        }
    }

    /**
     * Mengubah nilai menjadi angka.
     */
    private function angka(mixed $nilai): ?float
    {
        return is_numeric($nilai)
            ? (float) $nilai
            : null;
    }

    /**
     * Memperbarui status perangkat IoT.
     */
    private function perbaruiStatusPerangkat(
        bool $adaGambar,
        bool $ledMenyala
    ): void {
        $aktif = [
            'mikrokontroler',
            'sensor_ketinggian',
            'sensor_kekeruhan',
            'sensor_cahaya',
        ];

        if ($adaGambar) {
            $aktif[] = 'kamera';
        }

        PerangkatIot::whereIn('jenis_perangkat', $aktif)
            ->update([
                'status_perangkat' => 'Aktif',
            ]);

        PerangkatIot::where('jenis_perangkat', 'lampu')
            ->update([
                'status_perangkat' => $ledMenyala
                    ? 'Menyala'
                    : 'Siaga',
            ]);
    }

    /**
     * Membuat keterangan kondisi.
     */
    private function keterangan(
        string $status,
        float $air,
        float $keruh,
        ?string $sampah
    ): string {
        if ($status === 'Aman') {
            return 'Kondisi saluran normal.';
        }

        return 'Ketinggian air '
            . Klasifikasi::angka($air)
            . ' cm, kekeruhan '
            . Klasifikasi::angka($keruh)
            . ' NTU'
            . ($sampah
                ? ', sampah ' . strtolower($sampah)
                : '')
            . '.';
    }

    /**
     * Membuat keterangan ketika data belum lengkap.
     */
    private function keteranganFirebase(
        array $air,
        array $keruh,
        array $cahaya
    ): string {
        $bagian = [];

        if (isset($air['status_air'])) {
            $bagian[] = 'Status air: ' . $air['status_air'];
        }

        if (isset($air['status_sensor'])) {
            $bagian[] = 'Sensor ketinggian: '
                . $air['status_sensor'];
        }

        if (isset($keruh['status_sensor'])) {
            $bagian[] = 'Sensor kekeruhan: '
                . $keruh['status_sensor'];
        }

        if (isset($keruh['status_kekeruhan'])) {
            $bagian[] = 'Kondisi kekeruhan: '
                . $keruh['status_kekeruhan'];
        }

        if (isset($keruh['status_kalibrasi'])) {
            $bagian[] = 'Kalibrasi: '
                . $keruh['status_kalibrasi'];
        }

        if (isset($cahaya['status_cahaya'])) {
            $bagian[] = 'Pencahayaan: '
                . $cahaya['status_cahaya'];
        }

        return $bagian
            ? implode('. ', $bagian)
                . '. Menunggu data sensor valid untuk klasifikasi.'
            : 'Data sensor belum lengkap untuk menentukan kondisi drainase.';
    }

    /**
     * Menyimpan gambar.
     */
    private function simpanGambar(
        string $gambar,
        Carbon $waktu
    ): ?string {
        if (str_starts_with($gambar, 'http')) {
            return $gambar;
        }

        $biner = base64_decode(
            preg_replace(
                '#^data:image/\w+;base64,#',
                '',
                $gambar
            ),
            true
        );

        if ($biner === false || strlen($biner) < 100) {
            return null;
        }

        $path = 'captures/'
            . $waktu->format('Y/m/d/His')
            . '.jpg';

        Storage::disk('public')->put($path, $biner);

        return $path;
    }
}