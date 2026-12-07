<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Factory;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use InvalidArgumentException;

class VerifyFirebaseToken
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ambil Firebase ID Token dari header Authorization.
        $idToken = $request->bearerToken();

        if (! $idToken) {
            return response()->json([
                'success' => false,
                'message' => 'Firebase ID Token tidak ditemukan.',
            ], 401);
        }

        // Periksa konfigurasi kredensial Firebase server.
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

            // Simpan hasil verifikasi agar bisa digunakan controller.
            $request->attributes->set('firebase_user', $verifiedToken);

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

        return $next($request);
    }
}