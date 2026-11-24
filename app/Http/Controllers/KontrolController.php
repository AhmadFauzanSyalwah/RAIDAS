<?php

namespace App\Http\Controllers;

use App\Models\PerangkatIot;
use App\Models\PermintaanGambar;
use App\Services\FirebaseClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'token' => $this->firebase->customToken('operator-'.Auth::id(), ['role' => 'operator']),
        ]);
    }

    public function ambil(): JsonResponse
    {
        $perangkat = PerangkatIot::utama();
        if (! $perangkat) {
            return $this->gagal('Data perangkat belum ada. Jalankan php artisan db:seed.', 409);
        }

        $menunggu = PermintaanGambar::where('id_perangkat', $perangkat->id_perangkat)
            ->where('status_permintaan', 'menunggu')
            ->where('waktu_permintaan', '>=', now()->subSeconds(config('raidas.tunggu_permintaan_detik')))
            ->first();
        if ($menunggu) {
            return response()->json(['request_id' => $menunggu->id_permintaan, 'message' => 'Permintaan sebelumnya masih menunggu perangkat.'], 202);
        }

        $permintaan = PermintaanGambar::create([
            'status_permintaan' => 'menunggu',
            'id_operator' => Auth::id(),
            'id_perangkat' => $perangkat->id_perangkat,
        ]);

        try {
            $this->firebase->set('devices/'.config('raidas.device_key').'/commands/capture', [
                'request_id' => $permintaan->id_permintaan,
                'requested_at' => time(),
            ]);
        } catch (Throwable $e) {
            report($e);
            $permintaan->update(['status_permintaan' => 'gagal']);

            return $this->gagal('Server tidak bisa menghubungi Firebase. Periksa kredensial dan koneksi internet server.', 502);
        }

        return response()->json(['request_id' => $permintaan->id_permintaan], 201);
    }

    public function led(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:otomatis,manual'],
            'on' => ['sometimes', 'boolean'],
        ]);

        $kontrol = ['led_mode' => $data['mode']];
        if ($data['mode'] === 'otomatis') {
            $kontrol['led_on'] = false;
        } elseif (array_key_exists('on', $data)) {
            $kontrol['led_on'] = (bool) $data['on'];
        }

        return $this->tulis('control', $kontrol, 'Perintah LED gagal dikirim ke Firebase.');
    }

    public function interval(Request $request): JsonResponse
    {
        $data = $request->validate(['minutes' => ['required', 'integer', 'in:30,60,180']]);

        return $this->tulis('settings', ['interval_minutes' => (int) $data['minutes']], 'Interval gagal disimpan ke Firebase.');
    }

    private function tulis(string $cabang, array $nilai, string $pesanGagal): JsonResponse
    {
        try {
            $this->firebase->update('devices/'.config('raidas.device_key').'/'.$cabang, $nilai);
        } catch (Throwable $e) {
            report($e);

            return $this->gagal($pesanGagal.' Periksa kredensial dan koneksi internet server.', 502);
        }

        return response()->json(['ok' => true]);
    }

    private function gagal(string $pesan, int $kode): JsonResponse
    {
        return response()->json(['message' => $pesan], $kode);
    }
}
