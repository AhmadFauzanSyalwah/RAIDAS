<?php if (! ($ada)): ?>
    <div class="empty stack" data-kosong role="status" style="margin-bottom:16px">
        <b>Belum ada data dari perangkat.</b>
        Data pertama muncul setelah ESP32 mengirim pembacaan ke Firebase dan sinkronisasi ke database berjalan (<code>php artisan schedule:work</code>). Tekan "Ambil Data Sekarang" untuk meminta pembacaan langsung.
    </div>
<?php endif; ?>
<?php /**PATH D:\RAIDAS-main\resources\views/partials/kosong.blade.php ENDPATH**/ ?>