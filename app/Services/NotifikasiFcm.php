<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class NotifikasiFcm
{
    public function kirim(
        string $judul,
        string $isi,
        array $data = []
    ): void {
        try {
            $credentialsPath = config('firebase.credentials');

            if (
                ! $credentialsPath ||
                ! is_file($credentialsPath)
            ) {
                Log::error(
                    'FCM gagal: kredensial Firebase tidak tersedia.'
                );

                return;
            }

            $tokens = DeviceToken::query()
                ->where('is_active', true)
                ->pluck('token')
                ->filter()
                ->unique()
                ->values();

            if ($tokens->isEmpty()) {
                Log::info(
                    'FCM dilewati: tidak ada token aktif.'
                );

                return;
            }

            $messaging = (new Factory())
                ->withServiceAccount($credentialsPath)
                ->createMessaging();

            $dataNotifikasi = collect($data)
                ->map(
                    fn ($value) => is_scalar($value)
                        ? (string) $value
                        : json_encode($value)
                )
                ->all();

            foreach ($tokens as $token) {
                try {
                    $message = CloudMessage::new()
                        ->withToken($token)
                        ->withNotification(
                            Notification::create(
                                $judul,
                                $isi
                            )
                        )
                        ->withData($dataNotifikasi);

                    $messaging->send($message);
                } catch (Throwable $exception) {
                    Log::warning(
                        'Pengiriman FCM ke perangkat gagal.',
                        [
                            'error' => $exception->getMessage(),
                        ]
                    );
                }
            }
        } catch (Throwable $exception) {
            Log::error(
                'Layanan notifikasi FCM gagal.',
                [
                    'error' => $exception->getMessage(),
                ]
            );
        }
    }
}