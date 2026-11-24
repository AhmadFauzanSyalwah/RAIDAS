
<div class="chart" data-grafik>
    <div class="s" style="margin-bottom:8px">
        Skala tiap garis dihitung sendiri, jadi bandingkan pola perubahan, bukan tinggi garis.
    </div>

    <div data-grafik-area></div>

    <div class="ax" data-grafik-sumbu hidden>
        <span data-sumbu="awal"></span>
        <span>sekarang</span>
    </div>

    <div class="lg1">
        <span class="key-a" data-legenda="air">
            Ketinggian air (cm)
        </span>

        <span class="key-b" data-legenda="keruh">
        Nilai ADC
        </span>
    </div>

    <p class="empty" data-grafik-kosong hidden>
        <b>Belum ada pembacaan dalam 24 jam terakhir.</b>
        Grafik akan terisi ketika tersedia data sensor numerik.
    </p>

    <script type="application/json" data-grafik-data>@json($deret)</script>
</div>
