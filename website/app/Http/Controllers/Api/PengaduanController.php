<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengaduanRequest;
use App\Http\Requests\UpdatePengaduanAdminRequest;
use App\Models\Pengaduan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaduanController extends Controller
{
    public function store(StorePengaduanRequest $request): JsonResponse
    {
        $firebaseUid = $this->firebaseUid($request);

        if ($firebaseUid === null) {
            return response()->json([
                'message' => 'Identitas Firebase tidak valid.',
            ], 401);
        }

        $validated = $request->validated();
        $fotoPath = null;

        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store(
                'pengaduan',
                'public'
            );
        }

        $pengaduan = Pengaduan::create([
            'user_id' => null,
            'firebase_uid' => $firebaseUid,
            'kategori' => $validated['kategori'],
            'lokasi' => $validated['lokasi'] ?? 'Sekitar Perangkat RAIDAS',
            'deskripsi' => $validated['deskripsi'],
            'foto' => $fotoPath,
            'status' => 'Menunggu',
            'catatan_admin' => null,
        ]);

        return response()->json([
            'message' => 'Pengaduan berhasil dikirim.',
            'data' => $this->formatItem($pengaduan),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $firebaseUid = $this->firebaseUid($request);

        if ($firebaseUid === null) {
            return response()->json([
                'message' => 'Identitas Firebase tidak valid.',
            ], 401);
        }

        $query = Pengaduan::query()
            ->where('firebase_uid', $firebaseUid)
            ->latest();

        $items = $query->paginate(15);

        $items->getCollection()->transform(
            fn ($item) => $this->formatItem($item)
        );

        return response()->json($items);
    }

    public function show(
        Request $request,
        Pengaduan $pengaduan
    ): JsonResponse {
        $firebaseUid = $this->firebaseUid($request);

        if ($firebaseUid === null) {
            return response()->json([
                'message' => 'Identitas Firebase tidak valid.',
            ], 401);
        }

        if ($pengaduan->firebase_uid !== $firebaseUid) {
            return response()->json([
                'message' => 'Tidak memiliki akses ke laporan ini.',
            ], 403);
        }

        return response()->json([
            'data' => $this->formatItem($pengaduan),
        ]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $query = Pengaduan::query()->latest();

        if (
            $request->filled('kategori')
            && $request->kategori !== 'Semua'
        ) {
            $query->where('kategori', $request->kategori);
        }

        if (
            $request->filled('status')
            && $request->status !== 'Semua'
        ) {
            $query->where('status', $request->status);
        }

        $items = $query->paginate(15);

        $items->getCollection()->transform(
            fn ($item) => $this->formatItem($item)
        );

        $menungguCount = Pengaduan::where(
            'status',
            'Menunggu'
        )->count();

        $latestMenunggu = Pengaduan::where(
            'status',
            'Menunggu'
        )->latest()->first();

        return response()->json([
            'summary' => [
                'menunggu_count' => $menungguCount,
                'latest_menunggu' => $latestMenunggu ? [
                    'id' => $latestMenunggu->id,
                    'kategori' => $latestMenunggu->kategori,
                    'lokasi' => $latestMenunggu->lokasi,
                    'created_at' => $latestMenunggu->created_at
                        ?->toIso8601String(),
                ] : null,
            ],
            'reports' => $items,
        ]);
    }

    public function adminUpdate(
        UpdatePengaduanAdminRequest $request,
        Pengaduan $pengaduan
    ): JsonResponse {
        $validated = $request->validated();

        $pengaduan->update([
            'status' => $validated['status'],
            'catatan_admin' => $validated['catatan_admin']
                ?? $pengaduan->catatan_admin,
        ]);

        return response()->json([
            'message' => 'Status pengaduan berhasil diperbarui.',
            'data' => $this->formatItem($pengaduan),
        ]);
    }

    public function adminDestroy(Pengaduan $pengaduan): JsonResponse
    {
        if (!empty($pengaduan->foto)) {
            Storage::disk('public')->delete($pengaduan->foto);
        }

        $pengaduan->delete();

        return response()->json([
            'message' => 'Data pelaporan berhasil dihapus.',
        ]);
    }

    private function firebaseUid(Request $request): ?string
    {
        $firebaseUser = $request->attributes->get('firebase_user');

        if (
            !is_object($firebaseUser)
            || !method_exists($firebaseUser, 'claims')
        ) {
            return null;
        }

        $uid = $firebaseUser->claims()->get('sub');

        return is_string($uid) && $uid !== ''
            ? $uid
            : null;
    }

    private function formatItem(Pengaduan $item): array
    {
        return [
            'id' => $item->id,
            'user_id' => $item->user_id,
            'kategori' => $item->kategori,
            'lokasi' => $item->lokasi,
            'deskripsi' => $item->deskripsi,
            'foto_path' => $item->foto,
            'foto_url' => $item->foto
                ? Storage::disk('public')->url($item->foto)
                : null,
            'status' => $item->status,
            'catatan_admin' => $item->catatan_admin,
            'created_at' => $item->created_at?->toIso8601String(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];
    }
}