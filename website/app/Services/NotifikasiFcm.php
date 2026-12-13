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
    private const ADMIN_EMAIL = 'raidas.drainasecerdas@gmail.com';

    public function kirim(
        string $judul,
        string $isi,
        array $data = [],
        bool $khususAdmin = false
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

            $query = DeviceToken::query()
                ->where('is_active', true);

            if ($khususAdmin) {
                $query->whereRaw(
                    'LOWER(TRIM(email)) = ?',
                    [self::ADMIN_EMAIL]
                );
            }

            $tokens = $query
                ->pluck('token')
                ->filter()
                ->unique()
                ->values();

            if ($tokens->isEmpty()) {
                Log::info(
                    'FCM dilewati: tidak ada token aktif untuk penerima.',
                    [
                        'khusus_admin' => $khususAdmin,
                    ]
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

            Log::info('Pengiriman FCM selesai.', [
                'jumlah_token' => $tokens->count(),
                'khusus_admin' => $khususAdmin,
            ]);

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