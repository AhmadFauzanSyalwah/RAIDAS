<?php

namespace App\Http\Controllers;

use App\Models\PerangkatIot;
use App\Models\PermintaanGambar;
use App\Services\FirebaseClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class KontrolController extends Controller
{
    public function __construct(private FirebaseClient $firebase) {}

    public function token(): JsonResponse
    {
        if (! $this->firebase->configured()) {
            return $this->gagal('Firebase belum dikonfigurasi di server.', 503);
        }

        return response()->json([
            'token' => $this->firebase->customToken(
                'operator-'.Auth::id(),
                ['role' => 'operator']
            ),
        ]);
    }

    public function ambil(Request $request): JsonResponse
    {
        $perangkat = PerangkatIot::utama();

        if (! $perangkat) {
            return $this->gagal(
                'Data perangkat belum ada. Jalankan php artisan db:seed.',
                409
            );
        }

        PermintaanGambar::where('id_perangkat', $perangkat->id_perangkat)
            ->where('status_permintaan', 'menunggu')
            ->update(['status_permintaan' => 'dibatalkan']);

        $idOperator = $request->attributes->has('firebase_user')
            ? null
            : Auth::id();

        $permintaan = PermintaanGambar::create([
            'status_permintaan' => 'menunggu',
            'id_operator' => $idOperator,
            'id_perangkat' => $perangkat->id_perangkat,
        ]);

        try {
            $this->firebase->set(
                'devices/'.config('raidas.device_key').'/commands/capture',
                [
                    'request_id' => $permintaan->id_permintaan,
                    'requested_at' => time(),
                    'status' => 'pending',
                ]
            );
        } catch (Throwable $e) {
            report($e);

            $permintaan->update([
                'status_permintaan' => 'gagal',
            ]);

            return $this->gagal(
                'Server tidak bisa menghubungi Firebase. Periksa kredensial dan koneksi internet server.',
                502
            );
        }

        return response()->json([
            'request_id' => $permintaan->id_permintaan,
        ], 201);
    }

    /**
     * Kontrol LED sesuai struktur firmware ESP32:
     * /RAIDAS/kontrol/mode_led
     * /RAIDAS/kontrol/led
     */
    public function led(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:otomatis,manual'],
            'led' => ['sometimes', 'in:ON,OFF'],
            'state' => ['sometimes', 'boolean'],
            'on' => ['sometimes', 'boolean'],
            'sumber' => ['sometimes', 'string', 'max:30'],
        ]);

        $kontrol = [
            'mode_led' => $data['mode'],
        ];

        // Pada mode otomatis, ESP32 menentukan LED berdasarkan sensor.
        if ($data['mode'] === 'manual') {
            if (array_key_exists('led', $data)) {
                $kontrol['led'] = $data['led'];
            } elseif (array_key_exists('state', $data)) {
                $kontrol['led'] = $data['state'] ? 'ON' : 'OFF';
            } elseif (array_key_exists('on', $data)) {
                $kontrol['led'] = $data['on'] ? 'ON' : 'OFF';
            }
        }

        // Kirim perintah ke Firebase.
        try {
            $this->firebase->update('RAIDAS/kontrol', $kontrol);
        } catch (Throwable $e) {
            report($e);

            return $this->gagal(
                'Perintah LED gagal dikirim ke Firebase.',
                502
            );
        }

        // Simpan aktivitas setelah Firebase berhasil.
        try {
            DB::table('aktivitas_led')->insert([
                'mode_led' => $data['mode'],
                'status_led' => $kontrol['led'] ?? null,
                'sumber' => $data['sumber'] ?? 'website',
                'aktor' => $request->attributes->has('firebase_user')
                    ? 'firebase'
                    : (string) (Auth::id() ?? 'operator'),
                'waktu_aktivitas' => now(),
            ]);
        } catch (Throwable $e) {
            // Jangan menggagalkan kontrol yang sudah dikirim ke Firebase.
            report($e);
        }

        return response()->json([
            'ok' => true,
            'mode' => $data['mode'],
            'led' => $kontrol['led'] ?? null,
        ]);
    }

    /**
     * Riwayat maksimal 100 aktivitas LED terbaru.
     */
    public function aktivitasLed(Request $request): JsonResponse
    {
        $data = DB::table('aktivitas_led')
            ->orderByDesc('waktu_aktivitas')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'ok' => true,
            'data' => $data,
        ]);
    }

    public function interval(Request $request): JsonResponse
    {
        $data = $request->validate([
            'minutes' => ['required_without:seconds', 'nullable', 'numeric'],
            'seconds' => ['required_without:minutes', 'nullable', 'integer', 'in:5,1800,3600,7200'],
        ]);

        if (! empty($data['seconds'])) {
            $detik = (int) $data['seconds'];
            $menit = $detik === 5 ? 0.083333 : (int) round($detik / 60);
        } else {
            $menitRaw = (float) $data['minutes'];
            $menitDiizinkan = [0.083333, 30.0, 60.0, 120.0];
            $cocok = collect($menitDiizinkan)->first(
                fn (float $n): bool => abs($menitRaw - $n) < 0.001
            );

            if ($cocok === null) {
                return $this->gagal('Pilihan interval tidak valid.', 422);
            }

            $detik = (int) round($cocok * 60);
            $menit = $detik === 5 ? 0.083333 : (int) $cocok;
        }

        return $this->tulis(
            'settings',
            [
                'interval_minutes' => $menit,
                'interval_seconds' => $detik,
            ],
            'Interval gagal disimpan ke Firebase.'
        );
    }

    private function tulis(
        string $cabang,
        array $nilai,
        string $pesanGagal
    ): JsonResponse {
        try {
            $this->firebase->update(
                'devices/'.config('raidas.device_key').'/'.$cabang,
                $nilai
            );
        } catch (Throwable $e) {
            report($e);

            return $this->gagal(
                $pesanGagal.' Periksa kredensial dan koneksi internet server.',
                502
            );
        }

        return response()->json(['ok' => true]);
    }

    private function gagal(string $pesan, int $kode): JsonResponse
    {
        return response()->json([
            'message' => $pesan,
        ], $kode);
    }
}