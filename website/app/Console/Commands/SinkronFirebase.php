<?php
namespace App\Console\Commands;
use App\Models\PerangkatIot;
use App\Services\FirebaseClient;
use App\Services\PencatatPembacaan;
use Illuminate\Console\Command;
use Throwable;

class SinkronFirebase extends Command
{
    protected $signature = 'raidas:sinkron';

    protected $description = 'Salin pembacaan terbaru dari Firebase Realtime Database ke PostgreSQL';

    public function handle(
        FirebaseClient $firebase,
        PencatatPembacaan $pencatat
    ): int {
        if (! $firebase->configured()) {
            $this->error('Firebase belum dikonfigurasi.');

            return self::FAILURE;
        }

        $perangkat = PerangkatIot::utama();

        if (! $perangkat) {
            $this->error('Data perangkat belum tersedia di PostgreSQL.');

            return self::FAILURE;
        }

        try {
            // Membaca struktur Firebase yang digunakan ESP32.
            $data = $firebase->get('/RAIDAS');

            if (! is_array($data) || empty($data)) {
                $this->error('Data RAIDAS tidak ditemukan di Firebase.');

                return self::FAILURE;
            }

            // Memeriksa apakah payload sama dengan data terakhir.
            if ($pencatat->sudahAdaPayload($perangkat, $data)) {
                $this->line(
                    'Tidak ada perubahan data. Sinkronisasi dilewati.'
                );
            } else {
                // Menyimpan data baru jika payload berubah.
                $tersimpan = $pencatat->simpan($perangkat, $data);

                if ($tersimpan) {
                    $this->info(
                        "Pembacaan #{$tersimpan->id_pemantauan} berhasil disimpan."
                    );
                } else {
                    $this->warn(
                        'Data sensor belum lengkap atau tidak dapat disimpan.'
                    );
                }
            }

            // Memeriksa status keaktifan perangkat.
            $pencatat->tandaiTidakAktif(
                $perangkat,
                (int) config('raidas.interval_menit')
            );

        } catch (Throwable $e) {
            report($e);

            $this->error(
                'Gagal sinkronisasi: ' . $e->getMessage()
            );

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
