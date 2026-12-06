<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class NotifikasiFcmService
{
    /**
     * Mengirim notifikasi ketika status drainase berubah.
     */
    public function kirimPerubahanStatus(
        string $status,
        string $keterangan
    ): void {
        $statusNormal = ucfirst(strtolower(trim($status)));

        // Hanya tiga status ini yang menghasilkan notifikasi.
        if (! in_array($statusNormal, [
            'Aman',
            'Siaga',
            'Bahaya',
        ], true)) {
            return;
        }

        $credentialsPath = config('firebase.credentials');

        if (! $credentialsPath || ! is_file($credentialsPath)) {
            Log::error('Pengiriman notifikasi FCM gagal: kredensial Firebase tidak ditemukan.');
            return;
        }

        $tokens = DeviceToken::query()
            ->where('is_active', true)
            ->pluck('token')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($tokens)) {
            Log::info('Notifikasi FCM tidak dikirim: belum ada token perangkat aktif.');
            return;
        }

        $judul = match ($statusNormal) {
            'Aman' => 'Kondisi Drainase Aman',
            'Siaga' => 'Peringatan: Kondisi Drainase Siaga',
            'Bahaya' => 'Bahaya! Kondisi Drainase',
        };

        $pesan = $keterangan !== ''
            ? $keterangan
            : 'Status kondisi drainase berubah menjadi ' . $statusNormal . '.';

        try {
            $messaging = (new Factory())
                ->withServiceAccount($credentialsPath)
                ->createMessaging();

            $message = CloudMessage::new()
                ->withNotification(
                    Notification::create($judul, $pesan)
                )
                ->withData([
                    'type' => 'status_kondisi',
                    'status' => $statusNormal,
                    'title' => $judul,
                    'body' => $pesan,
                ]);

            // Gunakan sendMulticast sesuai versi Firebase SDK terpasang.
            $report = $messaging->sendMulticast(
                $message,
                $tokens
            );

            Log::info('Hasil pengiriman notifikasi FCM.', [
                'status' => $statusNormal,
                'jumlah_token' => count($tokens),
                'berhasil' => $report->successes()->count(),
                'gagal' => $report->failures()->count(),
            ]);

        } catch (Throwable $exception) {
            Log::error('Pengiriman notifikasi FCM gagal.', [
                'status' => $statusNormal,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}