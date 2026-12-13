export const $ = (selector, root = document) => root.querySelector(selector);
export const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

export function tampilkanBanner(teks, galat = false) {
    const banner = $('#banner');
    if (!banner) return;
    banner.hidden = !teks;
    banner.textContent = teks ?? '';
    banner.classList.toggle('err', galat);
}

function sinkronkanTombolTema() {
    const isDark = document.documentElement.dataset.theme === 'dark';
    const labelAksi = isDark ? 'Terang' : 'Gelap';
    const deskripsi = isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap';

    $$('[data-ganti-tema]').forEach((tombol) => {
        tombol.setAttribute('aria-pressed', String(isDark));
        tombol.setAttribute('aria-label', deskripsi);
        tombol.setAttribute('title', deskripsi);

        const label = $('[data-label-tema]', tombol);
        if (label) label.textContent = labelAksi;
    });
}

function isiRincian(dialog, d) {
    ['waktu', 'air', 'keruh', 'sampah', 'cahaya'].forEach((k) => {
        $(`[data-d="${k}"]`, dialog).textContent = d[k];
    });
    const status = $('[data-d="status"]', dialog);
    status.textContent = d.status;
    status.className = `bdg ${d.kelas}`;

    const gambar = $('[data-d="gambar"]', dialog);
    gambar.hidden = !d.gambar;
    if (d.gambar) gambar.src = d.gambar;
    $('[data-d="gambar-kosong"]', dialog).hidden = !!d.gambar;
}

export function pasangUmum() {
    $$('[data-muat-ulang]').forEach((tombol) => tombol.addEventListener('click', () => location.reload()));

    sinkronkanTombolTema();

    let temaTimer = null;

    $$('[data-ganti-tema]').forEach((tombol) =>
        tombol.addEventListener('click', (e) => {
            e.preventDefault();
            const root = document.documentElement;
            root.classList.add('tema-animasi');
            if (temaTimer) clearTimeout(temaTimer);

            const baru = root.dataset.theme === 'dark' ? 'light' : 'dark';
            root.dataset.theme = baru;
            sinkronkanTombolTema();

            try {
                localStorage.setItem('raidas-tema', baru);
            } catch {
                /* penyimpanan diblokir: tema tetap berlaku untuk sesi ini */
            }

            temaTimer = window.setTimeout(() => {
                root.classList.remove('tema-animasi');
            }, 680);
        }),
    );

    const dialog = $('#rincian');
    if (!dialog) return;
    $$('[data-detail]').forEach((tombol) =>
        tombol.addEventListener('click', () => {
            isiRincian(dialog, JSON.parse(tombol.dataset.detail));
            dialog.showModal();
        }),
    );
    $('[data-tutup]', dialog).addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog) dialog.close();
    });
}