<?php
    $operator = auth()->user();
?>

<?php $__env->startSection('content'); ?>
    <style>
        .pengguna-wrap .c {
            padding: 34px 36px !important;
            min-height: 340px !important;
            border-radius: 18px !important;
        }
        .pengguna-wrap .head {
            margin-bottom: 14px !important;
        }
        .pengguna-wrap .head h3 {
            font-size: 21px !important;
        }
        .pengguna-wrap .s {
            font-size: 15px !important;
            line-height: 1.6 !important;
        }
        .pengguna-wrap .row {
            padding: 18px 0 !important;
            font-size: 16px !important;
            gap: 16px !important;
        }
        .pengguna-wrap .row > b {
            font-size: 16.5px !important;
        }
        .pengguna-wrap .btn,
        .pengguna-wrap a.btn,
        .pengguna-wrap button.btn {
            background: linear-gradient(135deg, #1d4ed8 0%, #2f6cf0 100%) !important;
            color: #ffffff !important;
            border: 1px solid rgba(59, 130, 246, 0.75) !important;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22) !important;
            font-size: 14.5px !important;
            font-weight: 600 !important;
            padding: 10px 20px !important;
            border-radius: 11px !important;
            cursor: pointer;
        }
        .pengguna-wrap .btn:hover,
        .pengguna-wrap a.btn:hover,
        .pengguna-wrap button.btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%) !important;
            color: #ffffff !important;
        }
        .pengguna-tema-wrap {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
    </style>

    <div class="pengguna-wrap">
        <div class="c" id="pengguna">
            <div class="head">
                <h3>Akun operator</h3>
                <a class="btn d" href="<?php echo e(route('pengaturan')); ?>">Lihat Interval Data</a>
            </div>

            <div class="s">Hanya satu peran: Operator RAIDAS.</div>

            <div class="row">
                <span>Nama</span>
                <b><?php echo e($operator->nama_operator ?? '-'); ?></b>
            </div>

            <div class="row">
                <span>Nama pengguna</span>
                <b><?php echo e($operator->username ?? '-'); ?></b>
            </div>

            <div class="row">
                <span>Peran</span>
                <b>Operator RAIDAS</b>
            </div>

            <div class="row">
                <span>Preferensi tema</span>
                <span class="pengguna-tema-wrap">
                    <b data-bind="tema-aktif">Memeriksa…</b>
                    <button class="btn d" type="button" data-ganti-tema>Ganti Tema</button>
                </span>
            </div>

            <div class="row">
                <span>Sesi</span>
                <b>
                    <form method="post" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="btn d" type="submit">Keluar</button>
                    </form>
                </b>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const labelTema = document.querySelector('[data-bind="tema-aktif"]');

            const perbaruiLabelTema = () => {
                if (!labelTema) return;
                const tema = document.documentElement.dataset.theme
                    || localStorage.getItem('raidas-tema')
                    || 'dark';
                labelTema.textContent = tema === 'light' ? 'Mode Terang' : 'Mode Gelap';
            };

            perbaruiLabelTema();

            document.addEventListener('click', (e) => {
                if (e.target.closest && e.target.closest('[data-ganti-tema]')) {
                    setTimeout(perbaruiLabelTema, 30);
                }
            });

            const observer = new MutationObserver(perbaruiLabelTema);
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-theme'],
            });
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', [
    'bagian' => 'pengaturan',
    'judul' => 'Pengguna',
    'ket' => 'Informasi akun operator dan preferensi tampilan',
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\RAIDAS-web\resources\views/pengaturan/pengguna.blade.php ENDPATH**/ ?>