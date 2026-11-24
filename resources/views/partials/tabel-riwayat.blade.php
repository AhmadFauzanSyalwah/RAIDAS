<div class="tw" tabindex="0" role="region" aria-label="Tabel riwayat pemantauan, bisa digeser">
    <table>
        <thead>
            <tr>
                @foreach (['Diambil', 'Diterima', 'Sumber', 'Ketinggian', 'Kekeruhan', 'Sampah', 'Cahaya', 'Status'] as $kolom)
                    <th scope="col">{{ $kolom }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody @isset($live) data-live-rows="{{ $live }}" @endisset>
            @forelse ($baris as $r)
                <tr data-at="{{ $r['detik'] }}">
                    <td>{{ $r['at']->translatedFormat('j M, H:i:s') }}</td>
                    <td>{{ $r['diterima']->translatedFormat('j M, H:i:s') }}</td>
                    <td>{{ $r['sumber'] }}</td>
                    <td>{{ \App\Support\Klasifikasi::angka($r['air']) }} cm</td>
                    <td>{{ \App\Support\Klasifikasi::angka($r['keruh']) }} NTU</td>
                    <td>{{ $r['level_sampah'] ?? 'Belum dianalisis' }}</td>
                    <td>{{ $r['cahaya'] }}</td>
                    <td>@include('partials.badge', ['label' => $r['status']])</td>
                </tr>
            @empty
                <tr data-kosong-baris>
                    <td colspan="8">{{ $kosongPesan ?? 'Belum ada pembacaan tersimpan. Baris pertama muncul setelah data dari perangkat disinkronkan.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
