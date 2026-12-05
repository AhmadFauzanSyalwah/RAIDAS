@extends('layouts.app', ['bagian' => 'cahaya', 'judul' => 'Cahaya', 'ket' => 'Terang atau gelap dan kontrol LED'])
@use('App\Support\Klasifikasi')

@php
    $terbaruAman = is_array($terbaru ?? null) ? $terbaru : [];
    $ambangGelapLux = config('raidas.ambang.gelap_lux') ?? 20;

    $rawLux = $terbaruAman['lux'] ?? null;
    $luxAwal = ($rawLux !== null && $rawLux !== '' && is_numeric($rawLux))
        ? Klasifikasi::angka($rawLux)
        : '0';

    $cahayaAwal = $terbaruAman['cahaya'] ?? (
        ($rawLux !== null && $rawLux !== '' && is_numeric($rawLux))
            ? ((float) $rawLux < (float) $ambangGelapLux ? 'Gelap' : 'Terang')
            : 'Belum ada data'
    );
@endphp

@section('content')
    @include('partials.kosong', ['ada' => $terbaruAman ?: null])

    <style>
        .cahaya-wrap .c {
            padding: 32px 34px !important;
            border-radius: 18px !important;
        }
        .cahaya-wrap .c-utama {
            min-height: 270px !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
        }
        .cahaya-wrap .c-alur {
            min-height: 300px !important;
            padding: 34px 36px !important;
        }
        .cahaya-wrap .c h3 {
            font-size: 20px !important;
            margin-bottom: 6px !important;
        }
        .cahaya-wrap .c-alur .steps {
            margin-top: 16px !important;
            line-height: 1.9 !important;
            font-size: 16.5px !important;
        }
        .cahaya-wrap .lux-angka-baris {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-top: 14px;
        }
        .cahaya-wrap .lux-angka-baris [data-bind="lux"] {
            font-size: 48px !important;
            line-height: 1.05 !important;
            font-weight: 700 !important;
        }
        .cahaya-wrap .lux-satuan {
            font-size: 19px !important;
            font-weight: 600 !important;
            opacity: 0.8;
        }
        .cahaya-wrap .cahaya-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
        }
        .cahaya-wrap .cahaya-badges .bdg,
        .cahaya-wrap .cahaya-badges .bdg--lg {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 15px !important;
            line-height: 1.2 !important;
            font-weight: 700 !important;
            padding: 8px 16px !important;
            border-radius: 999px !important;
        }
        .cahaya-wrap .btn--lg {
            font-size: 15.5px !important;
            font-weight: 600 !important;
            padding: 11px 22px !important;
            border-radius: 10px;
            min-height: 42px;
        }
    </style>

    <div class="cahaya-wrap">
        <div class="c c-utama">
            <div>
                <div class="head">
                    <h3>Kondisi pencahayaan</h3>
                    <a class="btn btn--lg" href="{{ route('led') }}">Buka Kontrol LED</a>
                </div>

                <div class="lux-angka-baris" role="status">
                    <span data-bind="lux">{{ $luxAwal }}</span>
                    <span class="lux-satuan">lux</span>
                </div>
            </div>

            <div class="cahaya-badges">
                <span class="bdg {{ Klasifikasi::kelasBadge($cahayaAwal) }} bdg--lg" data-bind="badge-cahaya">
                    {{ $cahayaAwal }}
                </span>
                <span class="bdg nt bdg--lg" data-bind="badge-ambang">
                    BATAS GELAP &lt; {{ $ambangGelapLux }} LUX
                </span>
            </div>
        </div>

        <div class="c c-alur" style="margin-top:20px">
            <h3>Alur pengendalian pencahayaan</h3>
            <ol class="steps">
                <li>Sensor membaca cahaya.</li>
                <li>Sistem menentukan terang atau gelap.</li>
                <li>Jika gelap, LED menyala.</li>
                <li>Kamera mengambil gambar.</li>
                <li>LED mati.</li>
            </ol>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const ambangGelap = Number(@json($ambangGelapLux)) || 20;
            const elBadgeCahaya = document.querySelector('[data-bind="badge-cahaya"]');
            const elLux = document.querySelector('[data-bind="lux"]');

            const parseAngka = (raw) => {
                if (raw === null || raw === undefined || raw === '') return null;
                const num = Number(String(raw).trim().replace(',', '.'));
                return Number.isFinite(num) ? num : null;
            };

            const kelasBadge = (label) => {
                const l = String(label || '').toLowerCase();
                if (l.includes('terang') || l.includes('aman') || l.includes('normal')) return 'sf';
                if (l.includes('gelap') || l.includes('waspada') || l.includes('siaga')) return 'wb';
                if (l.includes('bahaya') || l.includes('error') || l.includes('gagal')) return 'db';
                return 'nt';
            };

            const perbaruiStatusCahaya = (luxRaw, cahayaRaw = null) => {
                const luxNum = parseAngka(luxRaw);
                if (luxNum !== null && elLux) {
                    elLux.textContent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(luxNum);
                }

                const label = cahayaRaw
                    ? String(cahayaRaw).trim()
                    : (luxNum !== null ? (luxNum < ambangGelap ? 'Gelap' : 'Terang') : null);

                if (label && elBadgeCahaya) {
                    const teks = label.charAt(0).toUpperCase() + label.slice(1).toLowerCase();
                    elBadgeCahaya.textContent = teks;
                    elBadgeCahaya.classList.remove('sf', 'wb', 'db', 'nt');
                    elBadgeCahaya.classList.add(kelasBadge(teks));
                }
            };

            window.addEventListener('raidas:reading', (e) => {
                const r = e.detail;
                if (!r || typeof r !== 'object') return;
                perbaruiStatusCahaya(r.lux ?? r.intensitas_cahaya, r.cahaya ?? r.status_cahaya ?? null);
            });

            const cfg = window.RAIDAS?.firebase || null;
            if (window.firebase && cfg && cfg.databaseURL) {
                try {
                    if (!window.firebase.apps?.length) {
                        window.firebase.initializeApp(cfg);
                    }
                    window.firebase.database().ref('RAIDAS/pencahayaan').on('value', (snap) => {
                        const p = snap.val();
                        if (!p || typeof p !== 'object') return;
                        perbaruiStatusCahaya(p.intensitas_cahaya, p.status_cahaya);
                    });
                } catch (_) {}
            }
        });
    </script>
@endsection