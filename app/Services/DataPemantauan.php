<?php

namespace App\Services;

use App\Models\Pemantauan;
use App\Models\StatusKondisi;
use App\Support\Klasifikasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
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

    public function terbaru(): ?array
    {
        $p = Pemantauan::with(self::RELASI)
            ->orderByDesc('waktu_pemantauan')
            ->first();

        return $p ? $this->tampil($p) : null;
    }

    public function terbaruCnn(): ?array
    {
        $dasar = $this->terbaru() ?? [];

        $cnn = DB::table('public.hasil_prediksi_cnn')
            ->orderByDesc('waktu_prediksi')
            ->orderByDesc('id_prediksi')
            ->first();

        if (! $cnn) {
            return $dasar ?: null;
        }

        $waktuCnn = ! empty($cnn->waktu_prediksi)
            ? Carbon::parse($cnn->waktu_prediksi)
            : ($dasar['at'] ?? null);

        $kelas = $cnn->kelas ?? null;
        $probBerisiko = isset($cnn->prob_berisiko) ? (float) $cnn->prob_berisiko : null;
        $confidence = isset($cnn->confidence) ? (float) $cnn->confidence : null;
        $namaFile = $cnn->nama_file ?? null;

        $baseUrl = rtrim((string) config('app.fastapi_url', env('FASTAPI_URL', 'http://127.0.0.1:8000')), '/');
        $gambarUrl = $namaFile
            ? $baseUrl . '/uploads/' . ltrim((string) $namaFile, '/')
            : ($dasar['gambar'] ?? null);

        return array_merge($dasar, [
            'at' => $waktuCnn,
            'waktu_prediksi' => $waktuCnn,
            'detik' => $waktuCnn?->timestamp ?? ($dasar['detik'] ?? null),
            'kelas' => $kelas,
            'status' => $kelas ? ucfirst(strtolower((string) $kelas)) : ($dasar['status'] ?? null),
            'prob_berisiko' => $probBerisiko,
            'confidence' => $confidence,
            'nama_file' => $namaFile,
            'nama_model' => $cnn->nama_model ?? null,
            'device_id' => $cnn->device_id ?? null,
            'deteksi' => $kelas ? 'CNN: ' . strtoupper((string) $kelas) : ($dasar['deteksi'] ?? null),
            'gambar' => $gambarUrl,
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
        $query = Pemantauan::with(self::RELASI)
            ->orderByDesc('waktu_pemantauan');

        if (filled($cari)) {
            $pola = '%' . mb_strtolower($cari) . '%';

            $query->where(function ($q) use ($pola) {
                $q->whereRaw('lower(jenis_pemantauan) like ?', [$pola])
                    ->orWhereHas('status', fn ($s) =>
                        $s->whereRaw('lower(status_kondisi) like ?', [$pola])
                    );
            });
        }

        if (in_array($sumber, ['Otomatis', 'Langsung'], true)) {
            $query->where('jenis_pemantauan', $sumber);
        }

        return $query->paginate($perHalaman)
            ->withQueryString()
            ->through(fn ($p) => $this->tampil($p));
    }

    /**
     * Data grafik 24 jam terakhir.
     */
    public function deret24Jam(): array
    {
        return Pemantauan::query()
            ->join(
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
            ])
            ->map(fn ($r) => [
                't' => Carbon::parse($r->waktu_pemantauan)->timestamp,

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
        $baris = StatusKondisi::with([
            'pemantauan.dataSensor',
            'pemantauan.gambar.penumpukan',
            'pemantauan.status',
        ])
            ->orderByDesc('waktu_status')
            ->limit(100)
            ->get();

        return $baris->filter(function ($s, $i) use ($baris) {
            $sebelumnya = $baris[$i + 1]->status_kondisi ?? 'Aman';

            return $s->status_kondisi !== 'Aman'
                || $sebelumnya !== 'Aman';
        })
            ->take($batas)
            ->map(fn ($s) => $s->pemantauan
                ? $this->tampil($s->pemantauan)
                : null
            )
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