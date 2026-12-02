<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HasilKlasifikasiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Periksa API key dari laptop SC.
        $apiKey = config('services.raidas_sc.api_key');
        $apiKeyDikirim = $request->header('X-RAIDAS-KEY');

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'API key RAIDAS SC belum dikonfigurasi.',
            ], 503);
        }

        if (
            !is_string($apiKeyDikirim) ||
            !hash_equals($apiKey, $apiKeyDikirim)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'API key tidak valid.',
            ], 401);
        }

        // Validasi data hasil prediksi CNN.
        $validated = $request->validate([
            'device_id' => 'required|string|max:255',
            'kelas' => 'required|in:aman,berisiko',
            'prob_berisiko' => 'required|numeric|between:0,1',
            'confidence' => 'required|numeric|between:0,1',
            'waktu' => 'required|date',
            'nama_file' => 'nullable|string|max:255',
            'path_gambar' => 'nullable|string',
            'url_gambar' => 'nullable|url',
            'threshold' => 'nullable|numeric|between:0,1',
            'nama_model' => 'nullable|string|max:255',
        ]);

        // Simpan hasil ke tabel PostgreSQL Website.
        $id = DB::table('hasil_prediksi_cnn')->insertGetId([
            'device_id' => $validated['device_id'],
            'kelas' => $validated['kelas'],
            'prob_berisiko' => $validated['prob_berisiko'],
            'confidence' => $validated['confidence'],
            'threshold' => $validated['threshold'] ?? 0.5,
            'nama_model' => $validated['nama_model']
                ?? 'mobilenetv2_aman_berisiko',
            'nama_file' => $validated['nama_file'] ?? null,
            'path_gambar' => $validated['url_gambar']
                ?? $validated['path_gambar']
                ?? null,
            'waktu_prediksi' => $validated['waktu'],
        ], 'id_prediksi');

        return response()->json([
            'success' => true,
            'message' => 'Hasil klasifikasi CNN berhasil disimpan.',
            'data' => [
                'id_prediksi' => $id,
                'device_id' => $validated['device_id'],
                'kelas' => $validated['kelas'],
            ],
        ], 201);
    }
}