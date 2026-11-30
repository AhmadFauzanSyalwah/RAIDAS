<?php

namespace App\Http\Controllers;

use App\Models\PerangkatIot;
use App\Services\DataPemantauan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HalamanController extends Controller
{
    public function __construct(private DataPemantauan $data) {}

    public function beranda(): View
    {
        return view('beranda', [
            'terbaru' => $this->data->terbaruCnn(),
            'riwayat' => $this->data->riwayat(6),
        ]);
    }

    public function pratinjau(): View
    {
        return view('beranda.pratinjau', [
            'terbaru' => $this->data->terbaruCnn(),
            'deret' => $this->data->deret24Jam(),
        ]);
    }

    public function visual(): View
    {
        return view('beranda.visual', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function air(): View
    {
        return view('air.ketinggian', [
            'terbaru' => $this->data->terbaruCnn(),
            'deret' => $this->data->deret24Jam(),
        ]);
    }

    public function kekeruhanAir(): View
    {
        return view('air.kekeruhan', [
            'terbaru' => $this->data->terbaru(),
            'deret' => $this->data->deret24Jam(),
        ]);
    }

    public function cahaya(): View
    {
        return view('cahaya.cahaya', [
            'terbaru' => $this->data->terbaru(),
        ]);
    }

    public function led(): View
    {
        return view('cahaya.led');
    }

    public function kamera(): View
    {
        return view('kamera.visual', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function ambilKamera(): View
    {
        return view('kamera.ambil', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function penumpukan(): View
    {
        return view('kamera.penumpukan', [
            'terbaru' => $this->data->terbaruCnn(),
        ]);
    }

    public function peringatan(): View
    {
        return view('beranda.peringatan', [
            'peringatan' => $this->data->peringatan(),
        ]);
    }

    public function riwayat(Request $request): View
    {
        $cari = trim((string) $request->query('q'));

        return view('riwayat.pemantauan', [
            'riwayat' => $this->data->riwayatHalaman(15, $cari, $request->query('sumber')),
            'cari' => $cari,
            'sumber' => $request->query('sumber'),
        ]);
    }

    public function waktuPencatatan(Request $request): View
    {
        $cari = trim((string) $request->query('q'));

        return view('riwayat.waktu', [
            'riwayat' => $this->data->riwayatHalaman(15, $cari, $request->query('sumber')),
            'terbaru' => $this->data->terbaru(),
            'cari' => $cari,
            'sumber' => $request->query('sumber'),
        ]);
    }

    public function perangkat(): View
    {
        return view('perangkat.status', [
            'perangkat' => PerangkatIot::orderBy('id_perangkat')->get(),
            'terbaru' => $this->data->terbaru(),
        ]);
    }

    public function konektivitas(): View
    {
        return view('perangkat.konektivitas', [
            'perangkat' => PerangkatIot::orderBy('id_perangkat')->get(),
            'terbaru' => $this->data->terbaru(),
        ]);
    }

    public function pengaturan(): View
    {
        return view('pengaturan.interval');
    }

    public function pengguna(): View
    {
        return view('pengaturan.pengguna');
    }
}