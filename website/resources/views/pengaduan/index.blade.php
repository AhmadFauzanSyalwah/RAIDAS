@extends('layouts.app')

@php
    $judul = 'Pelaporan';
    $ket = 'Kelola laporan masyarakat dari aplikasi RAIDAS Mobile, cek foto bukti, dan perbarui status penanganan.';
@endphp

@section('content')
<div class="c">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;">
        <strong>Daftar Pelaporan</strong>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <select id="filter-kategori" class="raidas-select" aria-label="Filter kategori pelaporan">
                <option value="Semua">Semua Kategori</option>
                <option value="Sampah Menumpuk">Sampah Menumpuk</option>
                <option value="Drainase Tersumbat">Drainase Tersumbat</option>
                <option value="Genangan atau Banjir">Genangan atau Banjir</option>
            </select>

            <select id="filter-status" class="raidas-select" aria-label="Filter status pelaporan">
                <option value="Semua">Semua Status</option>
                <option value="Menunggu">Menunggu</option>
                <option value="Diproses">Diproses</option>
                <option value="Selesai">Selesai</option>
                <option value="Tidak Valid">Tidak Valid</option>
            </select>

            <button type="button" id="btn-muat-ulang" class="btn">Muat Ulang</button>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr>
                    <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(148,163,184,.25);">Waktu</th>
                    <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(148,163,184,.25);">Kategori &amp; Lokasi</th>
                    <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(148,163,184,.25);">Deskripsi</th>
                    <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(148,163,184,.25);">Foto</th>
                    <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(148,163,184,.25);">Status</th>
                    <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(148,163,184,.25);">Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody id="tabel-pengaduan-body">
                <tr><td colspan="6" style="padding:14px;">Memuat data pelaporan...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var tbody = document.getElementById('tabel-pengaduan-body');
    var fKat = document.getElementById('filter-kategori');
    var fSt = document.getElementById('filter-status');

    function esc(v) {
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function ambilData() {
        var q = new URLSearchParams({ kategori: fKat.value, status: fSt.value });
        var res = await fetch('{{ route("pengaduan.data") }}?' + q.toString(), {
            headers: { 'Accept': 'application/json' }
        });
        var json = await res.json();
        var list = (json.reports && json.reports.data) ? json.reports.data : [];

        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="6" style="padding:14px;">Belum ada data pelaporan.</td></tr>';
            return;
        }

        tbody.innerHTML = list.map(function (row) {
            var statuses = ['Menunggu', 'Diproses', 'Selesai', 'Tidak Valid'];
            var optionsHtml = statuses.map(function (s) {
                return '<option value="' + s + '"' + (row.status === s ? ' selected' : '') + '>' + s + '</option>';
            }).join('');

            return '<tr>' +
                '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);">' + (row.created_at ? new Date(row.created_at).toLocaleString('id-ID') : '-') + '</td>' +
                '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);"><strong>' + esc(row.kategori) + '</strong><br><small style="opacity:.75;">' + esc(row.lokasi || 'Sekitar Perangkat RAIDAS') + '</small></td>' +
                '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);max-width:260px;">' + esc(row.deskripsi) + '</td>' +
                '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);">' + (row.foto_url ? '<a href="' + row.foto_url + '" target="_blank"><img src="' + row.foto_url + '" alt="Bukti" style="width:64px;height:48px;object-fit:cover;border-radius:6px;"></a>' : '-') + '</td>' +
                '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);"><strong>' + esc(row.status) + '</strong></td>' +
                '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);">' +
                    '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;min-width:260px;">' +
                        '<select id="st-' + row.id + '" class="raidas-select">' + optionsHtml + '</select>' +
                        '<input id="ct-' + row.id + '" class="raidas-input" type="text" value="' + esc(row.catatan_admin || '') + '" placeholder="Catatan tindak lanjut...">' +
                        '<button type="button" class="btn" onclick="simpanTindakLanjut(' + row.id + ')">Simpan</button>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        }).join('');
    }

    window.simpanTindakLanjut = async function (id) {
        var status = document.getElementById('st-' + id).value;
        var catatan_admin = document.getElementById('ct-' + id).value;

        var res = await fetch('/pengaduan/' + id, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ status: status, catatan_admin: catatan_admin })
        });

        if (res.ok) {
            ambilData();
        } else {
            alert('Gagal menyimpan perubahan.');
        }
    };

    fKat.addEventListener('change', ambilData);
    fSt.addEventListener('change', ambilData);
    document.getElementById('btn-muat-ulang').addEventListener('click', ambilData);

    ambilData();
})();
</script>
@endsection