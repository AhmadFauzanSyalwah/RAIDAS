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
  static const Color biru = Color(0xFF36B9E6);
  static const Color orange = Color(0xFFF59E0B);
  static const Color biruStatus = Color(0xFF2962DF);

  static const int jendela24Jam = 24 * 60 * 60;

  final List<Map<String, dynamic>> _dataGrafik = [];

  StreamSubscription<DatabaseEvent>? _langgananFirebase;

  double? _nilaiAirTerakhir;
  double? _nilaiAdcTerakhir;

  String _statusAir = 'BELUM TERSEDIA';
  String _statusAdc = 'BELUM TERSEDIA';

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
    _dataGrafik.clear();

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

        final statusAirBaru =
            (air['status_sensor'] ?? air['status_air'] ?? 'BELUM TERSEDIA')
                .toString()
                .toUpperCase();

        final statusAdcBaru = (keruh['status_kekeruhan'] ?? 'BELUM TERSEDIA')
            .toString()
            .toUpperCase();

        final nilaiBerubah =
            nilaiAir != _nilaiAirTerakhir || nilaiAdc != _nilaiAdcTerakhir;

        final statusBerubah =
            statusAirBaru != _statusAir || statusAdcBaru != _statusAdc;

        if (!nilaiBerubah && !statusBerubah) return;

        _nilaiAirTerakhir = nilaiAir;
        _nilaiAdcTerakhir = nilaiAdc;

        _statusAir = statusAirBaru;
        _statusAdc = statusAdcBaru;

        if (nilaiBerubah && (nilaiAir != null || nilaiAdc != null)) {
          final timestamp = DateTime.now().millisecondsSinceEpoch ~/ 1000;

          _tambahkanPembacaan(
            timestamp: timestamp,
            air: nilaiAir,
            adc: nilaiAdc,
          );
        }

        if (mounted) {
          setState(() {});
        }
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
    final index = _dataGrafik.indexWhere(
      (item) => item['t'] == timestamp,
    );

    if (index >= 0) {
      _dataGrafik[index] = {
        't': timestamp,
        'air': air ?? _dataGrafik[index]['air'],
        'adc': adc ?? _dataGrafik[index]['adc'],
      };
    } else {
      _dataGrafik.add({
        't': timestamp,
        'air': air,
        'adc': adc,
      });
    }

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

  List<double> _ambilNilai(
    List<Map<String, dynamic>> data,
    String parameter,
  ) {
    return data
        .map((item) => item[parameter] as double?)
        .whereType<double>()
        .where((nilai) => nilai.isFinite)
        .toList();
  }

  String _formatAngka(double nilai, {int desimal = 1}) {
    return nilai.toStringAsFixed(desimal).replaceAll('.', ',');
  }

  String _formatTerakhir(
    double? nilai, {
    int desimal = 1,
  }) {
    if (nilai == null) return 'Belum tersedia';

    return _formatAngka(nilai, desimal: desimal);
  }

  String _formatStatus(String status) {
    if (status.trim().isEmpty) return 'BELUM TERSEDIA';
    return status.replaceAll('_', ' ');
  }

  double _maksimumY(List<double> nilai) {
    if (nilai.isEmpty) return 10;

    final maksimum = nilai.reduce((a, b) => a > b ? a : b);

    if (maksimum <= 0) return 10;

    return maksimum * 1.15;
  }

  double _intervalY(double maksimum) {
    return maksimum <= 10 ? 2 : maksimum / 4;
  }

  List<FlSpot> _buatTitik(
    List<Map<String, dynamic>> data,
    String parameter,
    int sekarang,
  ) {
    final mulai = sekarang - jendela24Jam;

    return data.where((item) => item[parameter] is double).map((item) {
      final waktu = item['t'] as int;
      final nilai = item[parameter] as double;

      return FlSpot(
        (waktu - mulai) / 3600,
        nilai,
      );
    }).toList();
  }

  Widget _labelWaktu(
    BuildContext context,
    double value,
    TitleMeta meta,
  ) {
    final colors = Theme.of(context).colorScheme;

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
          fontSize: 10,
          color: colors.onSurfaceVariant,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _labelNilai(
    BuildContext context,
    double value,
    TitleMeta meta,
  ) {
    final colors = Theme.of(context).colorScheme;

    return SideTitleWidget(
      meta: meta,
      child: Text(
        value >= 100 ? value.toStringAsFixed(0) : value.toStringAsFixed(0),
        style: TextStyle(
          fontSize: 9,
          color: colors.onSurfaceVariant,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _grafikKosong(
    BuildContext context,
    Color warna,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      height: 230,
      width: double.infinity,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: colors.surfaceContainerHighest.withValues(alpha: 0.25),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.show_chart_rounded,
            size: 35,
            color: warna,
          ),
          const SizedBox(height: 10),
          Text(
            'Belum ada pembacaan dalam 24 jam terakhir.',
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 11,
              color: colors.onSurfaceVariant,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _grafik({
    required BuildContext context,
    required List<FlSpot> titik,
    required List<double> nilai,
    required Color warna,
  }) {
    if (titik.isEmpty) {
      return _grafikKosong(context, warna);
    }

    final colors = Theme.of(context).colorScheme;
    final maksimum = _maksimumY(nilai);

    return SizedBox(
      height: 260,
      child: LineChart(
        LineChartData(
          minX: 0,
          maxX: 24,
          minY: 0,
          maxY: maksimum,
          gridData: FlGridData(
            show: true,
            drawVerticalLine: false,
            horizontalInterval: _intervalY(maksimum),
            getDrawingHorizontalLine: (value) {
              return FlLine(
                color: colors.outlineVariant.withValues(alpha: 0.55),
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
            leftTitles: AxisTitles(
              sideTitles: SideTitles(
                showTitles: true,
                reservedSize: 38,
                interval: _intervalY(maksimum),
                getTitlesWidget: (value, meta) {
                  return _labelNilai(context, value, meta);
                },
              ),
            ),
            bottomTitles: AxisTitles(
              sideTitles: SideTitles(
                showTitles: true,
                reservedSize: 27,
                interval: 6,
                getTitlesWidget: (value, meta) {
                  return _labelWaktu(context, value, meta);
                },
              ),
            ),
          ),
          lineTouchData: LineTouchData(
            enabled: true,
            touchTooltipData: LineTouchTooltipData(
              getTooltipItems: (spots) {
                return spots.map((spot) {
                  return LineTooltipItem(
                    _formatAngka(spot.y, desimal: 2),
                    TextStyle(
                      color: colors.onInverseSurface,
                      fontWeight: FontWeight.w700,
                      fontSize: 11,
                    ),
                  );
                }).toList();
              },
            ),
          ),
          lineBarsData: [
            LineChartBarData(
              spots: titik,
              isCurved: false,
              color: warna,
              barWidth: 2.8,
              belowBarData: BarAreaData(
                show: true,
                color: warna.withValues(alpha: 0.13),
              ),
              dotData: FlDotData(
                show: titik.length <= 100,
                getDotPainter: (spot, percent, bar, index) {
                  return FlDotCirclePainter(
                    radius: titik.length > 40 ? 2.5 : 4,
                    color: warna,
                    strokeWidth: 1.5,
                    strokeColor: Colors.white,
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _statusChip(
    BuildContext context,
    String status,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: 12,
        vertical: 10,
      ),
      decoration: BoxDecoration(
        color: biruStatus.withValues(alpha: 0.09),
        borderRadius: BorderRadius.circular(30),
        border: Border.all(
          color: biruStatus.withValues(alpha: 0.25),
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(
            Icons.circle,
            size: 10,
            color: biruStatus,
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              'Status: ${_formatStatus(status)}',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: colors.onSurface,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _nilaiChip(
    BuildContext context,
    String nilai,
    String satuan,
    Color warna,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: 12,
        vertical: 10,
      ),
      decoration: BoxDecoration(
        color: warna.withValues(alpha: 0.09),
        borderRadius: BorderRadius.circular(30),
        border: Border.all(
          color: warna.withValues(alpha: 0.28),
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            Icons.circle,
            size: 10,
            color: warna,
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              'Angka: $nilai $satuan',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: colors.onSurface,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuGrafik({
    required BuildContext context,
    required String judul,
    required String nilai,
    required String satuan,
    required String status,
    required int jumlah,
    required Color warna,
    required List<FlSpot> titik,
    required List<double> dataNilai,
    required int desimal,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Card(
      margin: EdgeInsets.zero,
      elevation: 0,
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(22),
        side: BorderSide(
          color: colors.outlineVariant.withValues(alpha: 0.8),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              judul,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: colors.onSurface,
              ),
            ),
            const SizedBox(height: 15),
            _grafik(
              context: context,
              titik: titik,
              nilai: dataNilai,
              warna: warna,
            ),
            const SizedBox(height: 14),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _nilaiChip(
                  context,
                  nilai,
                  satuan,
                  warna,
                ),
                _statusChip(context, status),
              ],
            ),
            const SizedBox(height: 16),
            Text(
              '$jumlah pembacaan dalam 24 jam terakhir.',
              style: TextStyle(
                fontSize: 11,
                color: colors.onSurfaceVariant,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final sekarang = DateTime.now().millisecondsSinceEpoch ~/ 1000;

    final pembacaan = _ambilData24Jam(sekarang);

    final dataAir = _ambilNilai(pembacaan, 'air');
    final dataAdc = _ambilNilai(pembacaan, 'adc');

    final titikAir = _buatTitik(
      pembacaan,
      'air',
      sekarang,
    );

    final titikAdc = _buatTitik(
      pembacaan,
      'adc',
      sekarang,
    );

    final airTerbaru =
        _nilaiAirTerakhir ?? (dataAir.isNotEmpty ? dataAir.last : null);

    final adcTerbaru =
        _nilaiAdcTerakhir ?? (dataAdc.isNotEmpty ? dataAdc.last : null);

    final jumlahAir = dataAir.length;
    final jumlahAdc = dataAdc.length;

    return Column(
      children: [
        _kartuGrafik(
          context: context,
          judul: 'Tren Ketinggian Air',
          nilai: _formatTerakhir(airTerbaru),
          satuan: 'cm',
          status: _statusAir,
          jumlah: jumlahAir,
          warna: biru,
          titik: titikAir,
          dataNilai: dataAir,
          desimal: 1,
        ),
        const SizedBox(height: 14),
        _kartuGrafik(
          context: context,
          judul: 'Tren Tingkat Kekeruhan',
          nilai: _formatTerakhir(adcTerbaru, desimal: 0),
          satuan: 'ADC',
          status: _statusAdc,
          jumlah: jumlahAdc,
          warna: orange,
          titik: titikAdc,
          dataNilai: dataAdc,
          desimal: 0,
        ),
      ],
    );
  }
}
