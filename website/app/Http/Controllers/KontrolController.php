<?php

namespace App\Http\Controllers;

use App\Models\PerangkatIot;
use App\Models\PermintaanGambar;
use App\Services\FirebaseClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class KontrolController extends Controller
{
    public function __construct(private FirebaseClient $firebase) {}

    public function token(): JsonResponse
    {
        if (! $this->firebase->configured()) {
            return $this->gagal('Firebase belum dikonfigurasi di server.', 503);
        }

        return response()->json([
            'token' => $this->firebase->customToken(
                'operator-'.Auth::id(),
                ['role' => 'operator']
            ),
        ]);
    }

    /**
     * Meminta capture kamera ESP32 melalui IoT backend
     * dan meneruskan hasil klasifikasi CNN kepada mobile.
     */
    public function ambil(Request $request): JsonResponse
    {
        $perangkat = PerangkatIot::utama();

        if (! $perangkat) {
            return $this->gagal(
                'Data perangkat belum ada. Jalankan php artisan db:seed.',
                409
            );
        }

        $idOperator = $request->attributes->has('firebase_user')
            ? null
            : Auth::id();

        $permintaan = PermintaanGambar::create([
            'status_permintaan' => 'menunggu',
            'id_operator' => $idOperator,
            'id_perangkat' => $perangkat->id_perangkat,
        ]);

        try {
            $baseUrl = rtrim(
                (string) config('raidas.camera_backend.base_url'),
                '/'
            );

            if ($baseUrl === '') {
                throw new \RuntimeException(
                    'URL IoT camera backend belum dikonfigurasi.'
                );
            }

            $response = Http::connectTimeout(10)
                ->timeout(75)
                ->acceptJson()
                ->post($baseUrl.'/camera/request', [
                    'device_id' => config(
                        'raidas.camera_device_id',
                        'esp32-01'
                    ),
                ]);

            if (! $response->successful()) {
                $permintaan->update([
                    'status_permintaan' => 'gagal',
                ]);

                report(new \RuntimeException(
                    'IoT camera backend mengembalikan HTTP '
                    .$response->status().': '.$response->body()
                ));

                return $this->gagal(
                    'Backend kamera gagal memproses permintaan. HTTP '
                    .$response->status(),
                    502
                );
            }

            $hasil = $response->json();

            if (
                ! is_array($hasil)
                || ($hasil['status'] ?? null) !== 'success'
            ) {
                $permintaan->update([
                    'status_permintaan' => 'gagal',
                ]);

                report(new \RuntimeException(
                    'Respons IoT camera backend tidak valid.'
                ));

                return $this->gagal(
                    'Backend kamera tidak memberikan hasil capture yang valid.',
                    502
                );
            }

            $permintaan->update([
                'status_permintaan' => 'selesai',
            ]);

            return response()->json([
                'request_id' => $permintaan->id_permintaan,
                'data' => $hasil,
            ], 201);
        } catch (Throwable $e) {
            report($e);

            $permintaan->update([
                'status_permintaan' => 'gagal',
            ]);

            return $this->gagal(
                'Server gagal menghubungi IoT camera backend atau proses capture/CNN mengalami kendala.',
                502
            );
        }
    }

    /**
     * Kontrol LED sesuai struktur firmware ESP32:
     * /RAIDAS/kontrol/mode_led
     * /RAIDAS/kontrol/led
     */
    public function led(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:otomatis,manual'],
            'led' => ['sometimes', 'in:ON,OFF'],
            'state' => ['sometimes', 'boolean'],
            'on' => ['sometimes', 'boolean'],
            'sumber' => ['sometimes', 'string', 'max:30'],
        ]);

        $kontrol = [
            'mode_led' => $data['mode'],
        ];

        // Pada mode otomatis, ESP32 menentukan LED berdasarkan sensor.
        if ($data['mode'] === 'manual') {
            if (array_key_exists('led', $data)) {
                $kontrol['led'] = $data['led'];
            } elseif (array_key_exists('state', $data)) {
                $kontrol['led'] = $data['state'] ? 'ON' : 'OFF';
            } elseif (array_key_exists('on', $data)) {
                $kontrol['led'] = $data['on'] ? 'ON' : 'OFF';
            }
        }

        // Kirim perintah ke Firebase.
        try {
            $this->firebase->update('RAIDAS/kontrol', $kontrol);
        } catch (Throwable $e) {
            report($e);

            return $this->gagal(
                'Perintah LED gagal dikirim ke Firebase.',
                502
            );
        }

        // Simpan aktivitas setelah Firebase berhasil.
        try {
            DB::table('aktivitas_led')->insert([
                'mode_led' => $data['mode'],
                'status_led' => $kontrol['led'] ?? null,
                'sumber' => $data['sumber'] ?? 'website',
                'aktor' => $request->attributes->has('firebase_user')
                    ? 'firebase'
                    : (string) (Auth::id() ?? 'operator'),
                'waktu_aktivitas' => now(),
            ]);
        } catch (Throwable $e) {
            // Jangan menggagalkan kontrol yang sudah dikirim ke Firebase.
            report($e);
        }

        return response()->json([
            'ok' => true,
            'mode' => $data['mode'],
            'led' => $kontrol['led'] ?? null,
        ]);
    }

    /**
     * Riwayat maksimal 100 aktivitas LED terbaru.
     */
    public function aktivitasLed(Request $request): JsonResponse
    {
        $data = DB::table('aktivitas_led')
            ->orderByDesc('waktu_aktivitas')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'ok' => true,
            'data' => $data,
        ]);
    }

    public function interval(Request $request): JsonResponse
    {
        $data = $request->validate([
            'minutes' => ['required_without:seconds', 'nullable', 'numeric'],
            'seconds' => ['required_without:minutes', 'nullable', 'integer', 'in:10,1800,3600,7200'],
        ]);

        $menit10Detik = round(10 / 60, 6); // 0.166667

        if (! empty($data['seconds'])) {
            $detik = (int) $data['seconds'];
            $menit = $detik === 10 ? $menit10Detik : (int) round($detik / 60);
        } else {
            $menitRaw = (float) $data['minutes'];
            $menitDiizinkan = [$menit10Detik, 30.0, 60.0, 120.0];
            $cocok = collect($menitDiizinkan)->first(
                fn (float $n): bool => abs($menitRaw - $n) < 0.001
            );

            if ($cocok === null) {
                return $this->gagal('Pilihan interval tidak valid.', 422);
            }

            $detik = abs($cocok - $menit10Detik) < 0.001
                ? 10
                : (int) round($cocok * 60);
            $menit = $detik === 10 ? $menit10Detik : (int) $cocok;
        }

        $deviceKey = config('raidas.device_key', 'raidas-01');

        try {
            // 1. Simpan ke node settings perangkat
            $this->firebase->update(
                "devices/{$deviceKey}/settings",
                [
                    'interval_minutes' => $menit,
                    'interval_seconds' => $detik,
                ]
            );

            // 2. Sinkronkan ke RAIDAS/pengaturan agar listener utama & firmware selaras
            $this->firebase->update(
                'RAIDAS/pengaturan',
                [
                    'interval_menit' => $menit,
                    'interval_detik' => $detik,
                ]
            );
        } catch (Throwable $e) {
            report($e);

            return $this->gagal(
                'Interval gagal disimpan ke Firebase. Periksa kredensial dan koneksi internet server.',
                502
            );
        }

        return response()->json([
            'ok' => true,
            'interval_minutes' => $menit,
            'interval_seconds' => $detik,
        ]);
    }

    private function gagal(string $pesan, int $kode): JsonResponse
    {
        return response()->json([
            'message' => $pesan,
        ], $kode);
    }
}