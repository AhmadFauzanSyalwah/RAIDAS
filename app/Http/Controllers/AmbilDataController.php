<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AmbilDataController extends Controller
{
    public function ambil(Request $request): JsonResponse
    {
        $deviceId = trim((string) $request->input('device_id', 'esp32-01'));
        if ($deviceId === '') {
            $deviceId = 'esp32-01';
        }

        $fastapiUrl = rtrim(
            (string) config('services.fastapi.url', env('FASTAPI_URL', 'http://127.0.0.1:8000')),
            '/'
        );

        try {
            $response = Http::timeout(10)->post($fastapiUrl . '/trigger-capture', [
                'device_id' => $deviceId,
            ]);

            if (! $response->successful()) {
                return response()->json([
                    'ok' => false,
                    'pesan' => 'Gagal mengirim perintah ke layanan FastAPI.',
                ], 502);
            }

            return response()->json([
                'ok' => true,
                'pesan' => 'Perintah ambil foto dikirim ke ' . $deviceId . '. Menunggu hasil CNN...',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'pesan' => 'Tidak dapat terhubung ke FastAPI: ' . $e->getMessage(),
            ], 500);
        }
    }
}