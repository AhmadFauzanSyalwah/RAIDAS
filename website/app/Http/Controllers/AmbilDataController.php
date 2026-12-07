<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AmbilDataController extends Controller
{
    public function ambil(Request $request): JsonResponse
    {
        $defaultDevice = (string) config(
            'raidas.device_key',
            'esp32-01'
        );

        $deviceId = trim(
            (string) $request->input('device_id', $defaultDevice)
        );

        if ($deviceId === '') {
            $deviceId = $defaultDevice;
        }

        $fastapiUrl = rtrim(
            (string) config(
                'raidas.fastapi.base_url',
                config(
                    'services.fastapi.url',
                    env('FASTAPI_URL', 'http://192.168.100.25:8000')
                )
            ),
            '/'
        );

        $timeout = max(
            1,
            (int) config('raidas.fastapi.timeout', 10)
        );

        try {
            $response = Http::timeout($timeout)->post(
                $fastapiUrl . '/trigger-capture',
                [
                    'device_id' => $deviceId,
                ]
            );

            if (! $response->successful()) {
                $pesan = 'Gagal mengirim perintah ke layanan CNN.';

                return response()->json([
                    'ok' => false,
                    'pesan' => $pesan,
                    'message' => $pesan,
                    'detail' => $response->json(),
                ], 502);
            }

            $pesanSukses = (
                'Perintah ambil foto dikirim ke '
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
            $pesanError = (
                'Tidak dapat terhubung ke layanan CNN: '
                . $e->getMessage()
            );

            return response()->json([
                'ok' => false,
                'pesan' => $pesanError,
                'message' => $pesanError,
            ], 500);
        }
    }

    public function ubahInterval(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'interval_seconds' => [
                'required',
                'integer',
                'in:5,1800,3600,7200',
            ],
        ]);

        $cameraBackendUrl = rtrim(
            (string) config(
                'raidas.camera_backend.base_url',
                env(
                    'RAIDAS_CAMERA_BACKEND_URL',
                    'http://192.168.100.10:8001'
                )
            ),
            '/'
        );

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
                'message' => 'Tidak dapat terhubung ke Camera Backend.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    public function statusInterval(): JsonResponse
    {
        $cameraBackendUrl = rtrim(
            (string) config(
                'raidas.camera_backend.base_url',
                env(
                    'RAIDAS_CAMERA_BACKEND_URL',
                    'http://192.168.100.10:8001'
                )
            ),
            '/'
        );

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
                'message' => 'Tidak dapat terhubung ke Camera Backend.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }
}