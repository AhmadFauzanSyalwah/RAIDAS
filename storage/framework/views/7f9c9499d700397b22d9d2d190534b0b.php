<?php
    $firebase = app(\App\Services\FirebaseClient::class)->configured();
    $terbaruWaktu = \App\Models\Pemantauan::max('waktu_pemantauan');
    $boot = [
        'firebase' => $firebase ? config('firebase.web') : null,
        'deviceKey' => config('raidas.device_key'),
        'timezone' => config('app.timezone'),
        'ambang' => config('raidas.ambang'),
        'intervalMenit' => config('raidas.interval_menit'),
        'tungguDetik' => config('raidas.tunggu_permintaan_detik'),
        'lastAt' => $terbaruWaktu ? \Illuminate\Support\Carbon::parse($terbaruWaktu)->timestamp : null,
        'url' => [
            'token' => route('firebase.token'),
            'ambil' => route('kontrol.ambil'),
            'led' => route('kontrol.led'),
            'interval' => route('kontrol.interval'),
        ],
    ];
    $rel = [
        ['beranda', 'Beranda', 'home', ['beranda', 'pratinjau', 'visual', 'peringatan']],
        ['air', 'Air', 'drop', ['air']],
        ['cahaya', 'Cahaya', 'bulb', ['cahaya', 'led']],
        ['kamera', 'Kamera', 'cam', ['kamera']],
        ['database', 'Database', 'db', ['database']],
        ['perangkat', 'Perangkat', 'iot', ['perangkat']],
        ['pengaturan', 'Pengaturan', 'set', ['pengaturan']],
    ];
    $submenu = [
        'beranda' => [['Kondisi Saluran', route('beranda'), 'beranda'], ['Pratinjau Visual', route('pratinjau'), 'pratinjau'], ['Visual Terkini', route('visual'), 'visual'], ['Peringatan Dini', route('peringatan'), 'peringatan'], ['Riwayat Aktivitas', route('database'), null]],
        'air' => [['Ketinggian Air', route('air').'#ketinggian'], ['Kekeruhan Air', route('air').'#kekeruhan'], ['Penumpukan Sampah', route('air').'#sampah']],
        'cahaya' => [['Kondisi Cahaya', route('cahaya'), 'cahaya'], ['Kontrol LED', route('led'), 'led']],
        'kamera' => [['Visual Terkini', route('kamera').'#visual-terkini'], ['Ambil Gambar', route('kamera').'#ambil-gambar']],
        'database' => [['Riwayat Pemantauan', route('database').'#riwayat'], ['Waktu Pencatatan', route('database').'#waktu-pencatatan']],
        'perangkat' => [['Status Perangkat', route('perangkat').'#status'], ['Konektivitas', route('perangkat').'#konektivitas']],
        'pengaturan' => [['Interval Data', route('pengaturan').'#interval'], ['Pengguna', route('pengaturan').'#pengguna']],
    ];
    $operator = auth()->user();
    $inisial = strtoupper(mb_substr($operator->nama_operator, 0, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e($judul); ?> | RAIDAS</title>
    <link rel="icon" href="<?php echo e(asset('images/raidas-logo.png')); ?>" type="image/png">
    <script>try{var t=localStorage.getItem('raidas-tema')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.dataset.theme=t}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:ital,wght@0,600;0,700;1,700&display=swap">
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/raidas.css', 'resources/js/raidas.js']); ?>
    <script>window.RAIDAS = <?php echo e(\Illuminate\Support\Js::from($boot)); ?>;</script>
</head>
<body>
    <a class="skip" href="#isi">Lewati ke konten</a>
    <div class="app">
        <nav class="rail" aria-label="Menu utama">
            <img class="logo" src="<?php echo e(asset('images/raidas-logo.png')); ?>" alt="RAIDAS" width="52" height="88">
            <?php $__currentLoopData = $rel; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$rute, $label, $ikon, $cocok]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route($rute)); ?>" <?php if(request()->routeIs(...$cocok)): ?> aria-current="page" <?php endif; ?>>
                    <i><?php echo $__env->make('partials.ikon', ['n' => $ikon], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></i><?php echo e($label); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
        <aside class="sub">
            <h2>Drainase Cerdas</h2>
            <p>Monitoring Saluran Anda</p>
            <nav aria-label="Submenu <?php echo e($judul); ?>">
                <?php $__currentLoopData = $submenu[$bagian]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e($item[1]); ?>" <?php if(($item[2] ?? null) && request()->routeIs($item[2])): ?> aria-current="page" <?php endif; ?>><?php echo e($item[0]); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>
        </aside>
        <main id="isi">
            <div class="top">
                <form class="srch" action="<?php echo e(route('database')); ?>" method="get" role="search">
                    <input name="q" type="search" aria-label="Cari riwayat berdasarkan status atau sumber" placeholder="Cari status atau sumber" value="<?php echo e(request('q')); ?>">
                    <button type="submit" aria-label="Cari"><?php echo $__env->make('partials.ikon', ['n' => 'q'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></button>
                </form>
                <button class="ic" type="button" data-muat-ulang aria-label="Muat ulang halaman"><?php echo $__env->make('partials.ikon', ['n' => 'ref'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></button>
                <a class="ic" href="<?php echo e(route('peringatan')); ?>" aria-label="Peringatan dini"><?php echo $__env->make('partials.ikon', ['n' => 'bell'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></a>
                <div class="av"><i aria-hidden="true"><?php echo e($inisial); ?></i><?php echo e($operator->nama_operator); ?>

                    <form method="post" action="<?php echo e(route('logout')); ?>"><?php echo csrf_field(); ?><button type="submit">Keluar</button></form>
                </div>
            </div>
            <div id="banner" class="banner" role="status" hidden></div>
            <div class="hd"><h1><?php echo e($judul); ?></h1><span><?php echo e($ket); ?></span></div>
            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</body>
</html>
<?php /**PATH D:\RAIDAS-main\resources\views/layouts/app.blade.php ENDPATH**/ ?>