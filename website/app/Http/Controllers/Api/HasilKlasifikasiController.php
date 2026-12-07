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
        // Periksa API key dari server CNN / SC.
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

        if ($request->has('kelas') && is_string($request->input('kelas'))) {
            $request->merge([
                'kelas' => strtolower(trim($request->input('kelas'))),
            ]);
        }

        // Validasi data hasil prediksi CNN (mendukung bersih/kotor/penuh serta aman/berisiko).
        $validated = $request->validate([
            'device_id' => 'required|string|max:255',
            'kelas' => 'required|in:bersih,kotor,penuh,aman,berisiko',
            'prob_berisiko' => 'nullable|numeric|between:0,1',
            'confidence' => 'required|numeric|between:0,1',
            'waktu' => 'required|date',
            'nama_file' => 'nullable|string|max:255',
            'path_gambar' => 'nullable|string',
            'url_gambar' => 'nullable|url',
            'threshold' => 'nullable|numeric|between:0,1',
            'nama_model' => 'nullable|string|max:255',
        ]);

        $pathGambar = $validated['url_gambar']
            ?? $validated['path_gambar']
            ?? null;
        $namaFile = $validated['nama_file'] ?? null;

        // Cegah penyimpanan ganda jika file atau waktu + perangkat yang sama sudah tercatat.
        $sudahAda = DB::table('hasil_prediksi_cnn')
            ->where('device_id', $validated['device_id'])
            ->where(function ($query) use ($namaFile, $validated) {
                if (!empty($namaFile)) {
                    $query->where('nama_file', $namaFile)
                        ->orWhere('waktu_prediksi', $validated['waktu']);
                } else {
                    $query->where('waktu_prediksi', $validated['waktu']);
                }
            })
            ->value('id_prediksi');

        if ($sudahAda) {
            return response()->json([
                'success' => true,
                'duplicated' => true,
                'message' => 'Hasil klasifikasi CNN sudah tercatat sebelumnya.',
                'data' => [
                    'id_prediksi' => $sudahAda,
                    'device_id' => $validated['device_id'],
                    'kelas' => $validated['kelas'],
                ],
            ], 200);
        }

        // Simpan hasil baru ke tabel PostgreSQL Website.
        $id = DB::table('hasil_prediksi_cnn')->insertGetId([
            'device_id' => $validated['device_id'],
            'kelas' => $validated['kelas'],
            'prob_berisiko' => $validated['prob_berisiko'] ?? 0,
            'confidence' => $validated['confidence'],
            'threshold' => $validated['threshold'] ?? 0.5,
            'nama_model' => $validated['nama_model']
                ?? 'mobilenetv2_sampah_saluran',
            'nama_file' => $namaFile,
            'path_gambar' => $pathGambar,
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