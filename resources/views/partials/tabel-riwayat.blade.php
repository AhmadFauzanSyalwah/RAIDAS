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
                @php
                    $statusMentah = $r['status'] ?? ($r['kelas'] ?? ($r['level_sampah'] ?? null));
                    $statusLabel = filled($statusMentah) ? strtoupper((string) $statusMentah) : null;
                    $kelasBadge = \App\Support\Klasifikasi::kelasBadge($statusMentah);

                    $sampahTampil = filled($r['level_sampah'] ?? null)
                        ? strtoupper((string) $r['level_sampah'])
                        : 'Belum dianalisis';

                    $cahayaTampil = (isset($r['cahaya']) && $r['cahaya'] !== '' && $r['cahaya'] !== null)
                        ? $r['cahaya']
                        : '–';
                @endphp
                <tr data-at="{{ $r['detik'] }}">
                    <td>{{ $r['at']->translatedFormat('j M, H:i:s') }}</td>
                    <td>{{ $r['diterima']->translatedFormat('j M, H:i:s') }}</td>
                    <td><b>{{ $r['sumber'] }}</b></td>
                    <td>{{ \App\Support\Klasifikasi::angka($r['air']) }} cm</td>
                    <td>{{ \App\Support\Klasifikasi::angka($r['keruh']) }} NTU</td>
                    <td>{{ $sampahTampil }}</td>
                    <td>{{ $cahayaTampil }}</td>
                    <td>
                        @if ($statusLabel)
                            <span class="bdg {{ $kelasBadge }}">{{ $statusLabel }}</span>
                        @else
                            <span class="bdg nt">–</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr data-kosong-baris>
                    <td colspan="8">{{ $kosongPesan ?? 'Belum ada pembacaan tersimpan. Baris pertama muncul setelah data dari perangkat disinkronkan.' }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>