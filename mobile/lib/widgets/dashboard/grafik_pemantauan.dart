
import 'dart:async';

import 'package:firebase_database/firebase_database.dart';
import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';

class GrafikPemantauan extends StatefulWidget {
  final List<dynamic> data;

  const GrafikPemantauan({
    super.key,
    required this.data,
  });

  @override
  State<GrafikPemantauan> createState() => _GrafikPemantauanState();
}

class _GrafikPemantauanState extends State<GrafikPemantauan> {
  static const Color biruTerang = Color(0xFF2962DF);
  static const Color biruGelap = Color(0xFF9BB8FF);
  static const Color orange = Color(0xFFE6A23C);

  static const int jendela24Jam = 24 * 60 * 60;

  final List<Map<String, dynamic>> _dataGrafik = [];

  StreamSubscription<DatabaseEvent>? _langgananFirebase;

  double? _nilaiAirTerakhir;
  double? _nilaiAdcTerakhir;
  bool _pernahMenerimaFirebase = false;

  @override
  void initState() {
    super.initState();
    _masukkanDataAwal(widget.data);
    _dengarkanFirebase();
  }

  @override
  void didUpdateWidget(covariant GrafikPemantauan oldWidget) {
    super.didUpdateWidget(oldWidget);

    if (oldWidget.data != widget.data) {
      _masukkanDataAwal(widget.data);
    }
  }

  @override
  void dispose() {
    _langgananFirebase?.cancel();
    super.dispose();
  }

  double? _ambilAngka(dynamic nilai) {
    if (nilai == null || nilai == '') return null;

    if (nilai is num) {
      return nilai.toDouble();
    }

    return double.tryParse(nilai.toString());
  }

  int? _ambilTimestamp(dynamic nilai) {
    if (nilai == null) return null;

    var timestamp = int.tryParse(nilai.toString());

    if (timestamp == null || timestamp <= 0) {
      return null;
    }

    if (timestamp.abs() < 1000000000000) {
      timestamp *= 1000;
    }

    return timestamp ~/ 1000;
  }

  void _masukkanDataAwal(List<dynamic> data) {
    for (final item in data) {
      if (item is! Map) continue;

      final timestamp = _ambilTimestamp(item['t']);
      if (timestamp == null) continue;

      _tambahkanPembacaan(
        timestamp: timestamp,
        air: _ambilAngka(item['air']),
        adc: _ambilAngka(item['adc']),
        perbaruiTampilan: false,
      );
    }

    if (mounted) {
      setState(() {});
    }
  }

  void _dengarkanFirebase() {
    _langgananFirebase = FirebaseDatabase.instance.ref('RAIDAS').onValue.listen(
      (event) {
        final nilai = event.snapshot.value;

        if (nilai is! Map) return;

        final air = nilai['ketinggian_air'];
        final keruh = nilai['kekeruhan_air'];

        if (air is! Map || keruh is! Map) return;

        final nilaiAir = _ambilAngka(
          air['tinggi_air_cm'] ?? air['ketinggian_air_cm'],
        );

        final nilaiAdc = _ambilAngka(keruh['nilai_adc']);

        if (_pernahMenerimaFirebase &&
            nilaiAir == _nilaiAirTerakhir &&
            nilaiAdc == _nilaiAdcTerakhir) {
          return;
        }

        _pernahMenerimaFirebase = true;
        _nilaiAirTerakhir = nilaiAir;
        _nilaiAdcTerakhir = nilaiAdc;

        if (nilaiAir == null && nilaiAdc == null) return;

        final timestamp = DateTime.now().millisecondsSinceEpoch ~/ 1000;

        _tambahkanPembacaan(
          timestamp: timestamp,
          air: nilaiAir,
          adc: nilaiAdc,
        );
      },
      onError: (Object error) {
        debugPrint(
          'Gagal menerima pembacaan Firebase untuk grafik: $error',
        );
      },
    );
  }

  void _tambahkanPembacaan({
    required int timestamp,
    required double? air,
    required double? adc,
    bool perbaruiTampilan = true,
  }) {
    final sudahAda = _dataGrafik.any(
      (item) => item['t'] == timestamp,
    );

    if (sudahAda) return;

    _dataGrafik.add({
      't': timestamp,
      'air': air,
      'adc': adc,
    });

    _dataGrafik.sort(
      (a, b) => (a['t'] as int).compareTo(b['t'] as int),
    );

    if (perbaruiTampilan && mounted) {
      setState(() {});
    }
  }

  List<Map<String, dynamic>> _ambilData24Jam(int sekarang) {
    final batas = sekarang - jendela24Jam;

    return _dataGrafik.where((item) {
      final waktu = item['t'] as int;
      return waktu >= batas && waktu <= sekarang;
    }).toList();
  }

  double _normalisasi(
    double nilai,
    double minimum,
    double maksimum,
  ) {
    if (maksimum == minimum) return 50;

    return ((nilai - minimum) / (maksimum - minimum)) * 100;
  }

  List<FlSpot> _buatTitik(
    List<Map<String, dynamic>> pembacaan,
    String parameter,
    int sekarang,
  ) {
    final nilaiValid = pembacaan
        .map((item) => item[parameter] as double?)
        .whereType<double>()
        .toList();

    if (nilaiValid.isEmpty) return [];

    final minimum = nilaiValid.reduce((a, b) => a < b ? a : b);
    final maksimum = nilaiValid.reduce((a, b) => a > b ? a : b);
    final mulai = sekarang - jendela24Jam;

    return pembacaan.where((item) => item[parameter] is double).map((item) {
      final waktu = item['t'] as int;
      final nilai = item[parameter] as double;
      final x = (waktu - mulai).toDouble() / 3600;

      return FlSpot(
        x,
        _normalisasi(nilai, minimum, maksimum),
      );
    }).toList();
  }

  String _formatAngka(double nilai) {
    return nilai.toStringAsFixed(1).replaceAll('.', ',');
  }

  Widget _legenda(
    BuildContext context,
    Color warna,
    String judul,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 9,
          height: 9,
          decoration: BoxDecoration(
            color: warna,
            shape: BoxShape.circle,
          ),
        ),
        const SizedBox(width: 7),
        Flexible(
          child: Text(
            judul,
            style: TextStyle(
              fontSize: 10,
              color: colors.onSurfaceVariant,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      ],
    );
  }

  Widget _ringkasan(
    BuildContext context,
    String judul,
    List<double> nilai,
    String satuan,
    Color warna,
  ) {
    if (nilai.isEmpty) {
      return Expanded(
        child: _kartuRingkasan(
          context,
          judul,
          'Belum tersedia',
          'Belum tersedia',
          warna,
        ),
      );
    }

    final minimum = nilai.reduce((a, b) => a < b ? a : b);
    final maksimum = nilai.reduce((a, b) => a > b ? a : b);

    return Expanded(
      child: _kartuRingkasan(
        context,
        judul,
        '${_formatAngka(minimum)} $satuan',
        '${_formatAngka(maksimum)} $satuan',
        warna,
      ),
    );
  }

  Widget _kartuRingkasan(
    BuildContext context,
    String judul,
    String minimum,
    String maksimum,
    Color warna,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: warna.withValues(alpha: 0.07),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: warna.withValues(alpha: 0.18),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 7,
                height: 7,
                decoration: BoxDecoration(
                  color: warna,
                  shape: BoxShape.circle,
                ),
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  judul,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: colors.onSurfaceVariant,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            'Min. $minimum',
            style: TextStyle(
              fontSize: 10,
              color: colors.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            'Maks. $maksimum',
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w800,
              color: warna,
            ),
          ),
        ],
      ),
    );
  }

  Widget _grafikKosong(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      height: 185,
      width: double.infinity,
      alignment: Alignment.center,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: colors.surfaceContainerHighest.withValues(alpha: 0.30),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: colors.outlineVariant.withValues(alpha: 0.45),
        ),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.show_chart_rounded,
            size: 34,
            color: colors.onSurfaceVariant,
          ),
          const SizedBox(height: 12),
          Text(
            'Belum ada pembacaan dalam 24 jam terakhir. '
            'Grafik akan terisi ketika tersedia data sensor numerik.',
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 11,
              height: 1.5,
              color: colors.onSurfaceVariant,
            ),
          ),
        ],
      ),
    );
  }

  Widget _tampilanGrafik({
    required BuildContext context,
    required List<FlSpot> titikAir,
    required List<FlSpot> titikAdc,
  }) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final warnaAir = isDark ? biruGelap : biruTerang;

    return SizedBox(
      height: 185,
      child: LineChart(
        LineChartData(
          minX: 0,
          maxX: 24,
          minY: 0,
          maxY: 100,
          gridData: FlGridData(
            show: true,
            drawVerticalLine: false,
            horizontalInterval: 25,
            getDrawingHorizontalLine: (value) {
              return FlLine(
                color: colors.outlineVariant.withValues(alpha: 0.5),
                strokeWidth: 0.8,
              );
            },
          ),
          borderData: FlBorderData(show: false),
          titlesData: FlTitlesData(
            topTitles: const AxisTitles(
              sideTitles: SideTitles(showTitles: false),
            ),
            rightTitles: const AxisTitles(
              sideTitles: SideTitles(showTitles: false),
            ),
            leftTitles: const AxisTitles(
              sideTitles: SideTitles(showTitles: false),
            ),
            bottomTitles: AxisTitles(
              sideTitles: SideTitles(
                showTitles: true,
                reservedSize: 24,
                interval: 6,
                getTitlesWidget: (value, meta) {
                  final label = switch (value.round()) {
                    0 => '24j',
                    6 => '18j',
                    12 => '12j',
                    18 => '6j',
                    24 => 'Kini',
                    _ => '',
                  };

                  if (label.isEmpty) {
                    return const SizedBox.shrink();
                  }

                  return SideTitleWidget(
                    meta: meta,
                    child: Text(
                      label,
                      style: TextStyle(
                        fontSize: 9,
                        fontWeight: FontWeight.w600,
                        color: colors.onSurfaceVariant,
                      ),
                    ),
                  );
                },
              ),
            ),
          ),
          lineTouchData: const LineTouchData(
            enabled: true,
          ),
          lineBarsData: [
            if (titikAir.isNotEmpty)
              LineChartBarData(
                spots: titikAir,
                isCurved: false,
                color: warnaAir,
                barWidth: 2.8,
                dotData: FlDotData(
                  show: titikAir.length == 1,
                ),
              ),
            if (titikAdc.isNotEmpty)
              LineChartBarData(
                spots: titikAdc,
                isCurved: false,
                color: orange,
                barWidth: 2.8,
                dotData: FlDotData(
                  show: titikAdc.length == 1,
                ),
              ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;

    final warnaAir =
        theme.brightness == Brightness.dark ? biruGelap : biruTerang;

    final sekarang = DateTime.now().millisecondsSinceEpoch ~/ 1000;

    final pembacaan = _ambilData24Jam(sekarang);

    final dataAir = pembacaan
        .map((item) => item['air'] as double?)
        .whereType<double>()
        .toList();

    final dataAdc = pembacaan
        .map((item) => item['adc'] as double?)
        .whereType<double>()
        .toList();

    final titikAir = _buatTitik(pembacaan, 'air', sekarang);
    final titikAdc = _buatTitik(pembacaan, 'adc', sekarang);

    final airTersedia = dataAir.isNotEmpty;
    final adcTersedia = dataAdc.isNotEmpty;

    final legendaAir = airTersedia
        ? 'Ketinggian: ${_formatAngka(dataAir.reduce((a, b) => a < b ? a : b))} '
            'sampai ${_formatAngka(dataAir.reduce((a, b) => a > b ? a : b))} cm'
        : 'Ketinggian: belum tersedia';

    final legendaAdc = adcTersedia
        ? 'ADC: ${_formatAngka(dataAdc.reduce((a, b) => a < b ? a : b))} '
            'sampai ${_formatAngka(dataAdc.reduce((a, b) => a > b ? a : b))}'
        : 'ADC: belum tersedia';

    return Card(
      margin: EdgeInsets.zero,
      elevation: theme.brightness == Brightness.dark ? 1 : 0,
      shadowColor: Colors.black.withValues(alpha: 0.10),
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: colors.outlineVariant.withValues(
            alpha: theme.brightness == Brightness.dark ? 0.65 : 0.8,
          ),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 34,
                  height: 34,
                  decoration: BoxDecoration(
                    color: warnaAir.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    Icons.show_chart_rounded,
                    color: warnaAir,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Grafik Pemantauan 24 Jam',
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: colors.onSurface,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Perubahan ketinggian air dan nilai ADC',
                        style: TextStyle(
                          fontSize: 11,
                          color: colors.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            Wrap(
              spacing: 14,
              runSpacing: 9,
              children: [
                _legenda(context, warnaAir, legendaAir),
                _legenda(context, orange, legendaAdc),
              ],
            ),
            const SizedBox(height: 16),
            if (!airTersedia && !adcTersedia)
              _grafikKosong(context)
            else
              _tampilanGrafik(
                context: context,
                titikAir: titikAir,
                titikAdc: titikAdc,
              ),
            const SizedBox(height: 10),
            Text(
              'Skala setiap garis dihitung secara terpisah. '
              'Bandingkan pola perubahan, bukan tinggi garis.',
              style: TextStyle(
                fontSize: 10,
                height: 1.5,
                color: colors.onSurfaceVariant,
                fontStyle: FontStyle.italic,
              ),
            ),
            const SizedBox(height: 15),
            Row(
              children: [
                _ringkasan(
                  context,
                  'Ketinggian Air',
                  dataAir,
                  'cm',
                  warnaAir,
                ),
                const SizedBox(width: 10),
                _ringkasan(
                  context,
                  'Nilai ADC',
                  dataAdc,
                  '',
                  orange,
                ),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              '${pembacaan.length} pembacaan dalam 24 jam',
              style: TextStyle(
                fontSize: 10,
                color: colors.onSurfaceVariant,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
