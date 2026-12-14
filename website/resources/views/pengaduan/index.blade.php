@extends('layouts.app')

@php
    $judul = 'Pelaporan';
    $ket = 'Kelola laporan masyarakat dari aplikasi RAIDAS Mobile, cek foto bukti, dan perbarui status penanganan.';
@endphp

@section('content')
<style>
    .raidas-notif {
        display: none;
        margin-bottom: 12px;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 13px;
    }

    .raidas-notif--success {
        background: rgba(34, 197, 94, 0.14);
        color: #166534;
        border: 1px solid rgba(34, 197, 94, 0.35);
    }

    .raidas-notif--error {
        background: rgba(239, 68, 68, 0.14);
        color: #991b1b;
        border: 1px solid rgba(239, 68, 68, 0.35);
    }

    .btn-hapus-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 8px;
        border: 1px solid rgba(239, 68, 68, 0.45);
        background: rgba(239, 68, 68, 0.14);
        color: #dc2626;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease, opacity 0.15s ease;
    }

    .btn-hapus-icon:hover:not(:disabled) {
        background: #dc2626;
        color: #ffffff;
    }

    .btn-hapus-icon:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    /* Penyesuaian tema gelap: ubah aksen/notifikasi hijau ke biru */
    html.dark .raidas-notif--success,
    body.dark .raidas-notif--success,
    html[data-theme="dark"] .raidas-notif--success,
    body[data-theme="dark"] .raidas-notif--success {
        background: rgba(37, 99, 235, 0.2);
        color: #93c5fd;
        border: 1px solid rgba(59, 130, 246, 0.45);
    }

    html.dark .btn,
    body.dark .btn,
    html[data-theme="dark"] .btn,
    body[data-theme="dark"] .btn {
        background-color: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    html.dark .btn:hover:not(:disabled),
    body.dark .btn:hover:not(:disabled),
    html[data-theme="dark"] .btn:hover:not(:disabled),
    body[data-theme="dark"] .btn:hover:not(:disabled) {
        background-color: #1d4ed8;
        border-color: #1d4ed8;
    }

    @media (prefers-color-scheme: dark) {
        html:not([data-theme="light"]) .raidas-notif--success,
        body:not([data-theme="light"]) .raidas-notif--success {
            background: rgba(37, 99, 235, 0.2);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, 0.45);
        }

        html:not([data-theme="light"]) .btn,
        body:not([data-theme="light"]) .btn {
            background-color: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        html:not([data-theme="light"]) .btn:hover:not(:disabled),
        body:not([data-theme="light"]) .btn:hover:not(:disabled) {
            background-color: #1d4ed8;
            border-color: #1d4ed8;
        }
    }
</style>

<div class="c">
    <div id="notif-pengaduan" class="raidas-notif" role="status" aria-live="polite"></div>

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
    var btnMuatUlang = document.getElementById('btn-muat-ulang');
    var notifBox = document.getElementById('notif-pengaduan');
    var notifTimer = null;

    var trashIconSvg =
        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" ' +
        'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<polyline points="3 6 5 6 21 6"></polyline>' +
        '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>' +
        '<path d="M10 11v6"></path>' +
        '<path d="M14 11v6"></path>' +
        '<path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>' +
        '</svg>';

    function esc(v) {
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function tampilNotif(pesan, tipe) {
        if (!notifBox) return;
        if (notifTimer) {
            clearTimeout(notifTimer);
        }

        notifBox.textContent = pesan;
        notifBox.classList.remove('raidas-notif--success', 'raidas-notif--error');
        notifBox.classList.add(tipe === 'error' ? 'raidas-notif--error' : 'raidas-notif--success');
        notifBox.style.display = 'block';

        notifTimer = setTimeout(function () {
            notifBox.style.display = 'none';
        }, 3500);
    }

    async function ambilData(opts) {
        opts = opts || {};
        var dariTombolMuatUlang = Boolean(opts.dariTombolMuatUlang);
        var silent = Boolean(opts.silent);
        var teksTombolAwal = btnMuatUlang ? btnMuatUlang.textContent : 'Muat Ulang';

        if (dariTombolMuatUlang && btnMuatUlang) {
            btnMuatUlang.disabled = true;
            btnMuatUlang.textContent = 'Memuat...';
        }

        try {
            var q = new URLSearchParams({
                kategori: fKat.value,
                status: fSt.value,
                _t: Date.now()
            });

            var res = await fetch('{{ route("pengaduan.data") }}?' + q.toString(), {
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'Cache-Control': 'no-cache'
                }
            });

            if (!res.ok) {
                throw new Error('Gagal memuat data (' + res.status + ')');
            }

            var json = await res.json();
            var list = (json.reports && json.reports.data) ? json.reports.data : [];

            if (!list.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="padding:14px;">Belum ada data pelaporan.</td></tr>';
            } else {
                tbody.innerHTML = list.map(function (row) {
                    var statuses = ['Menunggu', 'Diproses', 'Selesai', 'Tidak Valid'];
                    var optionsHtml = statuses.map(function (s) {
                        return '<option value="' + s + '"' + (row.status === s ? ' selected' : '') + '>' + s + '</option>';
                    }).join('');

                    return '<tr id="row-' + row.id + '">' +
                        '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);">' + (row.created_at ? new Date(row.created_at).toLocaleString('id-ID') : '-') + '</td>' +
                        '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);"><strong>' + esc(row.kategori) + '</strong><br><small style="opacity:.75;">' + esc(row.lokasi || 'Sekitar Perangkat RAIDAS') + '</small></td>' +
                        '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);max-width:260px;">' + esc(row.deskripsi) + '</td>' +
                        '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);">' + (row.foto_url ? '<a href="' + esc(row.foto_url) + '" target="_blank"><img src="' + esc(row.foto_url) + '" alt="Bukti" style="width:64px;height:48px;object-fit:cover;border-radius:6px;"></a>' : '-') + '</td>' +
                        '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);"><strong>' + esc(row.status) + '</strong></td>' +
                        '<td style="padding:10px;border-bottom:1px solid rgba(148,163,184,.15);">' +
                            '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;min-width:290px;">' +
                                '<select id="st-' + row.id + '" class="raidas-select">' + optionsHtml + '</select>' +
                                '<input id="ct-' + row.id + '" class="raidas-input" type="text" value="' + esc(row.catatan_admin || '') + '" placeholder="Catatan tindak lanjut...">' +
                                '<button type="button" class="btn" onclick="simpanTindakLanjut(' + row.id + ', this)">Simpan</button>' +
                                '<button type="button" class="btn-hapus-icon" title="Hapus pelaporan" aria-label="Hapus pelaporan" onclick="hapusPengaduan(' + row.id + ', this)">' + trashIconSvg + '</button>' +
                            '</div>' +
                        '</td>' +
                    '</tr>';
                }).join('');
            }

            if (dariTombolMuatUlang) {
                tampilNotif('Data pelaporan berhasil dimuat ulang.', 'success');
            }
            return true;
        } catch (err) {
            console.error(err);
            if (!silent) {
                tampilNotif('Gagal memuat ulang data pelaporan.', 'error');
            }
            return false;
        } finally {
            if (dariTombolMuatUlang && btnMuatUlang) {
                btnMuatUlang.disabled = false;
                btnMuatUlang.textContent = teksTombolAwal;
            }
        }
    }

    window.simpanTindakLanjut = async function (id, btnEl) {
        var statusEl = document.getElementById('st-' + id);
        var catatanEl = document.getElementById('ct-' + id);
        if (!statusEl || !catatanEl) return;

        var status = statusEl.value;
        var catatan_admin = catatanEl.value;
        var teksAwal = btnEl ? btnEl.textContent : 'Simpan';

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Menyimpan...';
        }

        try {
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
                await ambilData({ silent: true });
                tampilNotif('Perubahan status & catatan pengaduan berhasil disimpan.', 'success');
            } else {
                tampilNotif('Gagal menyimpan perubahan (kode: ' + res.status + ').', 'error');
            }
        } catch (e) {
            tampilNotif('Terjadi kesalahan jaringan saat menyimpan perubahan.', 'error');
        } finally {
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = teksAwal;
            }
        }
    };

    window.hapusPengaduan = async function (id, btnEl) {
        if (!confirm('Apakah Anda ingin menghapusnya?')) {
            return;
        }

        if (btnEl) {
            btnEl.disabled = true;
        }

        try {
            var res = await fetch('/pengaduan/' + id, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                }
            });

            if (res.ok) {
                await ambilData({ silent: true });
                tampilNotif('Data pelaporan berhasil dihapus.', 'success');
            } else {
                tampilNotif('Gagal menghapus pelaporan (kode: ' + res.status + ').', 'error');
                if (btnEl) btnEl.disabled = false;
            }
        } catch (e) {
            tampilNotif('Terjadi kesalahan jaringan saat menghapus pelaporan.', 'error');
            if (btnEl) btnEl.disabled = false;
        }
    };

    fKat.addEventListener('change', function () { ambilData(); });
    fSt.addEventListener('change', function () { ambilData(); });
    btnMuatUlang.addEventListener('click', function () { ambilData({ dariTombolMuatUlang: true }); });

    ambilData();
})();
</script>
@endsection