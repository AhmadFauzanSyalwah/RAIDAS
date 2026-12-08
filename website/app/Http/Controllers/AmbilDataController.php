<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AmbilDataController extends Controller
{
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

        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'pesan' => 'Tidak dapat terhubung ke IoT Backend: '
                    . $e->getMessage(),
                'message' => 'Tidak dapat terhubung ke IoT Backend.',
            ], 500);
        }
    }

    /**
     * Mengubah interval capture kamera melalui IoT Backend.
     */
    public function ubahInterval(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'interval_seconds' => [
                'required',
                'integer',
                'in:5,1800,3600,7200',
            ],
        ]);

        $cameraBackendUrl = $this->cameraBackendUrl();

        try {
            $response = Http::timeout(15)->put(
                $cameraBackendUrl . '/camera/interval',
                [
                    'interval_seconds' => (int) $validated['interval_seconds'],
                ]
            );

            if (! $response->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal mengubah interval capture.',
                    'detail' => $response->json(),
                ], 502);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Interval capture berhasil diperbarui.',
                'data' => $response->json(),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke IoT Backend.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mengambil status interval capture dari IoT Backend.
     */
    public function statusInterval(): JsonResponse
    {
        $cameraBackendUrl = $this->cameraBackendUrl();

        try {
            $response = Http::timeout(10)->get(
                $cameraBackendUrl . '/camera/interval'
            );

            if (! $response->successful()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal mengambil status interval capture.',
                    'detail' => $response->json(),
                ], 502);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Status interval berhasil diperoleh.',
                'data' => $response->json(),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak dapat terhubung ke IoT Backend.',
                'detail' => $e->getMessage(),
            ], 500);
        }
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
