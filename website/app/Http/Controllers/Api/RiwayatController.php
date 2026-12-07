<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DataPemantauan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function __construct(
        private DataPemantauan $data
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sumber' => [
                'nullable',
                'string',
                'in:Otomatis,Langsung,kamera_esp32-01',
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $riwayat = $this->data->riwayatHalaman(
            15,
            trim((string) $request->query('q')),
            $request->query('sumber')
        );

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pemantauan berhasil diambil.',
            'data' => $riwayat->items(),
            'pagination' => [
                'current_page' => $riwayat->currentPage(),
                'last_page' => $riwayat->lastPage(),
                'per_page' => $riwayat->perPage(),
                'total' => $riwayat->total(),
                'has_more_pages' => $riwayat->hasMorePages(),
            ],
        ]);
    }
}