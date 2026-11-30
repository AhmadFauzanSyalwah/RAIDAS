@extends('layouts.app', ['bagian' => 'cahaya', 'judul' => 'Kontrol LED', 'ket' => 'Terang atau gelap dan kontrol LED'])

@section('content')
    <div class="g g2">
        <div class="c">
            <h3>Mode kontrol LED</h3>
            <div class="s">Otomatis: LED menyala sendiri saat kondisi gelap. Manual: Anda yang menyalakan dan mematikan.</div>
            <div class="sw" style="margin-top:14px" role="group" aria-label="Mode LED">
                <button type="button" data-led-mode="otomatis" aria-pressed="false" disabled>Otomatis</button>
                <button type="button" data-led-mode="manual" aria-pressed="false" disabled>Manual</button>
            </div>
            <p class="s" data-bind="led-mode-teks" style="margin-top:12px" role="status">Memuat mode dari perangkat…</p>
        </div>
        <div class="c">
            <h3>Status LED 3W</h3>
            <div class="val" data-bind="led">–</div>
            <button class="btn d" type="button" data-led-toggle disabled>Nyalakan LED</button>
            <p class="s" data-led-status role="status" style="margin-top:8px"></p>
        </div>
    </div>
    <div class="c" style="margin-top:16px">
        <h3>Log aktivitas LED</h3>
        <div class="tw" tabindex="0" role="region" aria-label="Log aktivitas LED, bisa digeser">
            <table style="min-width:420px">
                <thead><tr><th scope="col">Waktu</th><th scope="col">Kejadian</th><th scope="col">Pemicu</th></tr></thead>
                <tbody data-led-log>
                    <tr data-kosong-baris><td colspan="3">Belum ada kejadian LED yang dilaporkan perangkat.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
