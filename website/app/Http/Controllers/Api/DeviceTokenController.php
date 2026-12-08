<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Factory;
use Throwable;
use InvalidArgumentException;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'platform' => ['required', 'in:android,ios'],
        ]);

        $idToken = $request->bearerToken();

        if (! $idToken) {
            return response()->json([
                'success' => false,
                'message' => 'Firebase ID Token tidak ditemukan.',
            ], 401);
        }

        $credentialsPath = config('firebase.credentials');

        if (! $credentialsPath || ! is_file($credentialsPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Konfigurasi Firebase server belum tersedia.',
            ], 503);
        }

        try {
            $auth = (new Factory())
                ->withServiceAccount($credentialsPath)
                ->createAuth();

            $auth->verifyIdToken($idToken, true);

        } catch (FailedToVerifyToken | InvalidArgumentException $exception) {
    Log::warning('Firebase ID Token ditolak.', [
        'exception' => get_class($exception),
        'error' => $exception->getMessage(),
    ]);

        return response()->json([
            'success' => false,
            'message' => 'Firebase ID Token tidak valid atau sudah kedaluwarsa.',
        ], 401);

        } catch (Throwable $exception) {
            Log::error('Gagal memverifikasi Firebase ID Token.', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Layanan verifikasi Firebase sedang bermasalah.',
            ], 503);
        }

        $deviceToken = DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'device_name' => $validated['device_name'] ?? null,
                'platform' => $validated['platform'],
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Token FCM berhasil didaftarkan.',
            'data' => [
                'id' => $deviceToken->id,
                'platform' => $deviceToken->platform,
                'is_active' => $deviceToken->is_active,
            ],
        ]);
    }
}