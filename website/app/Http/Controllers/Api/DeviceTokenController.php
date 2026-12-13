<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Factory;
use InvalidArgumentException;
use Throwable;

class DeviceTokenController extends Controller
{
    /**
     * Memverifikasi Firebase ID Token dan mengambil UID serta email.
     */
    private function verifyFirebaseUser(Request $request): array|JsonResponse
    {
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

            $verifiedToken = $auth->verifyIdToken($idToken, true);
            $claims = $verifiedToken->claims();

            $firebaseUid = $claims->get('sub');
            $email = $claims->get('email');

            if (! is_string($firebaseUid) || $firebaseUid === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Firebase UID tidak ditemukan.',
                ], 401);
            }

            if (! is_string($email) || trim($email) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Email akun Firebase tidak ditemukan.',
                ], 401);
            }

            return [
                'uid' => $firebaseUid,
                'email' => strtolower(trim($email)),
            ];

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
    }

    /**
     * Mendaftarkan atau memperbarui token FCM perangkat.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'platform' => ['required', 'in:android,ios'],
        ]);

        $verifiedUser = $this->verifyFirebaseUser($request);

        if ($verifiedUser instanceof JsonResponse) {
            return $verifiedUser;
        }

        $deviceToken = DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'firebase_uid' => $verifiedUser['uid'],
                'email' => $verifiedUser['email'],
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

    /**
     * Menonaktifkan token FCM milik pengguna yang sedang login.
     */
    public function deactivate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4096'],
        ]);

        $verifiedUser = $this->verifyFirebaseUser($request);

        if ($verifiedUser instanceof JsonResponse) {
            return $verifiedUser;
        }

        $updated = DeviceToken::query()
            ->where('token', $validated['token'])
            ->where('firebase_uid', $verifiedUser['uid'])
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => $updated > 0
                ? 'Token FCM berhasil dinonaktifkan.'
                : 'Token tidak aktif atau tidak ditemukan untuk akun ini.',
        ]);
    }
}