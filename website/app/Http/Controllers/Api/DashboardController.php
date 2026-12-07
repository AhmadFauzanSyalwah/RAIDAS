<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DataPemantauan;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private DataPemantauan $data
    ) {}

    public function index(): JsonResponse
    {
        $terbaru = $this->data->terbaruCnn();

        return response()->json([
            'success' => true,
            'message' => 'Data dashboard RAIDAS berhasil diambil.',
            'data' => [
                'terbaru' => $terbaru,
                'riwayat' => $this->data->riwayat(6)->values(),
                'grafik_24_jam' => $this->data->deret24Jam(),
                'peringatan' => $this->data->peringatan(30)->values(),
            ],
        ]);
    }
}