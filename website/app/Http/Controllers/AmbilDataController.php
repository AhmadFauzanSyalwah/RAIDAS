<?php

namespace App\Http\Controllers;

use App\Services\FirebaseClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class AmbilDataController extends Controller
{
    public function __construct(private ?FirebaseClient $firebase = null) {}

    /**
     * Mengirim permintaan capture manual ke IoT Backend.
     */
    public function ambil(Request $request): JsonResponse
    {
        $defaultDevice = (string) config(
            'raidas.camera_device_id',
            'esp32-01'
        );

        $deviceId = trim(
            (string) $request->input('device_id', $defaultDevice)
        );

        if ($deviceId === '') {
            $deviceId = $defaultDevice;
        }

        $cameraBackendUrl = $this->cameraBackendUrl();

        $timeout = max(
            1,
            (int) config('raidas.fastapi.timeout', 10)
        );

        try {
            $response = Http::timeout($timeout)->post(
                $cameraBackendUrl . '/camera/request',
                [
                    'device_id' => $deviceId,
                ]
            );

            if (! $response->successful()) {
                return response()->json([
                    'ok' => false,
                    'pesan' => 'Gagal mengirim permintaan capture ke IoT Backend.',
                    'message' => 'Gagal mengirim permintaan capture ke IoT Backend.',
                    'detail' => $response->json(),
                ], 502);
            }

            $pesanSukses = (
                'Permintaan capture berhasil dikirim ke '
                . $deviceId
                . '. Menunggu hasil CNN...'
            );

            return response()->json([
                'ok' => true,
                'pesan' => $pesanSukses,
                'message' => $pesanSukses,
                'data' => $response->json(),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'pesan' => 'Tidak dapat terhubung ke IoT Backend: '
                    . $e->getMessage(),
                'message' => 'Tidak dapat terhubung ke IoT Backend.',
            ], 500);
        }
    }

    /**
     * Mengubah interval capture kamera: simpan ke Firebase terlebih dahulu,
     * lalu teruskan ke IoT Backend secara non-blocking jika tersedia.
     */
    public function ubahInterval(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'interval_seconds' => [
                'required',
                'integer',
                'in:10,1800,3600,7200',
            ],
        ]);

        $detik = (int) $validated['interval_seconds'];
        $menit = $detik === 10
            ? round(10 / 60, 6)
            : (int) round($detik / 60);

        $deviceKey = (string) config('raidas.device_key', 'raidas-01');
        $firebaseClient = $this->firebase ?? app(FirebaseClient::class);
        $firebaseTersimpan = false;
        $firebaseError = null;

        try {
            $firebaseClient->update(
                "devices/{$deviceKey}/settings",
                [
                    'interval_seconds' => $detik,
                    'interval_minutes' => $menit,
                ]
            );

            $firebaseClient->update(
                'RAIDAS/pengaturan',
                [
                    'interval_detik' => $detik,
                    'interval_menit' => $menit,
                ]
            );

            $firebaseTersimpan = true;
        } catch (Throwable $e) {
            report($e);
            $firebaseError = $e->getMessage();
        }

        $cameraBackendUrl = $this->cameraBackendUrl();
        $backendTersimpan = false;
        $backendData = null;
        $warning = null;

        if ($cameraBackendUrl !== '') {
            try {
                $response = Http::connectTimeout(3)
                    ->timeout(5)
                    ->put(
                        $cameraBackendUrl . '/camera/interval',
                        [
                            'interval_seconds' => $detik,
                        ]
                    );

                if ($response->successful()) {
                    $backendTersimpan = true;
                    $backendData = $response->json();
                } else {
                    $warning = 'IoT Backend merespons HTTP ' . $response->status() . '.';
                }
            } catch (Throwable $e) {
                report($e);
                $warning = 'IoT Backend belum aktif atau tidak satu jaringan.';
            }
        } else {
            $warning = 'URL IoT Backend belum dikonfigurasi.';
        }

        if (! $firebaseTersimpan && ! $backendTersimpan) {
            return response()->json([
                'ok' => false,
                'message' => 'Interval gagal disimpan ke Firebase maupun IoT Backend.',
                'detail' => $firebaseError ?? $warning,
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'interval_seconds' => $detik,
            'interval_minutes' => $menit,
            'firebase_synced' => $firebaseTersimpan,
            'backend_synced' => $backendTersimpan,
            'warning' => $backendTersimpan ? null : $warning,
            'message' => $backendTersimpan
                ? 'Interval capture berhasil diperbarui ke Firebase dan IoT Backend.'
                : 'Interval tersimpan ke Firebase (' . ($warning ?? 'IoT Backend belum aktif') . ').',
            'data' => $backendData,
        ]);
    }

    /**
     * Mengambil status interval capture dari Firebase (dengan fallback ke IoT Backend jika aktif).
     */
    public function statusInterval(): JsonResponse
    {
        $deviceKey = (string) config('raidas.device_key', 'raidas-01');
        $firebaseClient = $this->firebase ?? app(FirebaseClient::class);

        try {
            $pengaturan = $firebaseClient->get('RAIDAS/pengaturan');
            $settings = $firebaseClient->get("devices/{$deviceKey}/settings");

            $detik = $settings['interval_seconds']
                ?? $pengaturan['interval_detik']
                ?? null;

            $menit = $settings['interval_minutes']
                ?? $pengaturan['interval_menit']
                ?? (is_numeric($detik)
                    ? ((int) $detik === 10 ? round(10 / 60, 6) : round(((int) $detik) / 60, 4))
                    : null);

            if ($detik !== null || $menit !== null) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Status interval berhasil diperoleh dari Firebase.',
                    'interval_seconds' => is_numeric($detik) ? (int) $detik : null,
                    'interval_minutes' => is_numeric($menit) ? (float) $menit : null,
                ]);
            }
        } catch (Throwable $e) {
            report($e);
        }

        $cameraBackendUrl = $this->cameraBackendUrl();
        if ($cameraBackendUrl !== '') {
            try {
                $response = Http::connectTimeout(3)
                    ->timeout(5)
                    ->get($cameraBackendUrl . '/camera/interval');

                if ($response->successful()) {
                    return response()->json([
                        'ok' => true,
                        'message' => 'Status interval berhasil diperoleh.',
                        'data' => $response->json(),
                    ]);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'ok' => true,
            'message' => 'Interval belum tercatat di Firebase maupun IoT Backend.',
            'interval_seconds' => null,
            'interval_minutes' => null,
        ]);
    }

    /**
     * Mengambil alamat IoT Backend dari konfigurasi.
     */
    private function cameraBackendUrl(): string
    {
        return rtrim(
            (string) config(
                'raidas.camera_backend.base_url',
                'http://iot-backend:8000'
            ),
            '/'
        );
    }
}