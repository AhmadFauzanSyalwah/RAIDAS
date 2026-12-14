import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';

import '../services/dashboard_service.dart';

class DetailKetinggianAirPage extends StatefulWidget {
  const DetailKetinggianAirPage({super.key});

  @override
  State<DetailKetinggianAirPage> createState() =>
      _DetailKetinggianAirPageState();
}

class _DetailKetinggianAirPageState extends State<DetailKetinggianAirPage> {
  static const Color navy = Color(0xFF00007A);
  static const Color airColor = Color(0xFF2563EB);
  static const Color adcColor = Color(0xFF16A6A1);

  final DashboardService _service = DashboardService();

  late Future<Map<String, dynamic>> _future;

  Color get _warnaTeks => Theme.of(context).colorScheme.onSurface;

  Color get _warnaSekunder => Theme.of(context).colorScheme.onSurfaceVariant;

  Color get _warnaPermukaan => Theme.of(context).colorScheme.surface;

  Color get _warnaGaris => Theme.of(context).colorScheme.outlineVariant;

  bool get _modeGelap => Theme.of(context).brightness == Brightness.dark;

  @override
  void initState() {
    super.initState();
    _future = _service.getDashboard();
  }

  void _muatUlang() {
    setState(() {
      _future = _service.getDashboard();
    });
  }

  String _nilai(dynamic value) {
    if (value == null || value.toString().trim().isEmpty) {
      return 'Belum tersedia';
    }
    return value.toString();
  }

  double? _angka(dynamic value) {
    if (value is num) return value.toDouble();
    return double.tryParse(value?.toString() ?? '');
  }

  String _formatAngka(dynamic value) {
    final angka = _angka(value);
    if (angka == null) return 'Belum tersedia';

    return angka.toStringAsFixed(1).replaceAll('.', ',');
  }

  String _formatPersentase(dynamic value) {
    final angka = _angka(value);
    if (angka == null) return 'Belum dianalisis';

    final hasil = angka.abs() <= 1 ? angka * 100 : angka;
    return '${hasil.toStringAsFixed(1).replaceAll('.', ',')}%';
  }

  String _waktu(dynamic value) {
    if (value == null) return '';

    final tanggal = DateTime.tryParse(value.toString());
    if (tanggal == null) return '';

    final lokal = tanggal.toLocal();
    const bulan = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];

    final hari = lokal.day.toString();
    final namaBulan = bulan[lokal.month - 1];
    final tahun = lokal.year;
    final jam = lokal.hour.toString().padLeft(2, '0');
    final menit = lokal.minute.toString().padLeft(2, '0');

    return '$hari $namaBulan $tahun, $jam.$menit';
  }

  Widget _kartu({
    required String judul,
    required Widget isi,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: _warnaPermukaan,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: _warnaGaris.withValues(alpha: 0.35),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: _modeGelap ? 0.12 : 0.04,
            ),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            judul,
            style: TextStyle(
              color: _warnaTeks,
              fontSize: 16,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 16),
          isi,
        ],
      ),
    );
  }

  Widget _baris(String label, String nilai) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                color: _warnaSekunder,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              style: TextStyle(
                color: _warnaTeks,
                fontSize: 13,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuKetinggian(Map<String, dynamic> terbaru) {
    final level = _nilai(terbaru['level_air']);
    final warnaLevel = level.toUpperCase() == 'BAHAYA'
        ? Colors.red
        : level.toUpperCase() == 'SIAGA'
            ? Colors.orange
            : Colors.green;

    return _kartu(
      judul: 'Ketinggian air',
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                _formatAngka(terbaru['air']),
                style: TextStyle(
                  color: _warnaTeks,
                  fontSize: 34,
                  fontWeight: FontWeight.w800,
                ),
              ),
              Padding(
                padding: const EdgeInsets.only(bottom: 5, left: 5),
                child: Text(
                  'cm',
                  style: TextStyle(
                    color: _warnaSekunder,
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            'Sensor ultrasonik AJ-SR04M',
            style: TextStyle(
              color: _warnaSekunder,
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 18),
          _baris(
            'Status sensor',
            _nilai(terbaru['status_sensor_air']),
          ),
          _baris(
            'Status air',
            _nilai(terbaru['status_air']),
          ),
          Align(
            alignment: Alignment.centerLeft,
            child: Container(
              padding: const EdgeInsets.symmetric(
                horizontal: 14,
                vertical: 7,
              ),
              decoration: BoxDecoration(
                color: warnaLevel.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Text(
                level,
                style: TextStyle(
                  color: warnaLevel,
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  List<FlSpot> _buatTitik(
    List<Map<String, dynamic>> data,
    String field,
    DateTime sekarang,
  ) {
    final awal = sekarang.subtract(const Duration(hours: 24));

    final valid = data.where((item) {
      final waktu = _angka(item['t']);
      final nilai = _angka(item[field]);

      if (waktu == null || nilai == null) return false;

      final tanggal = DateTime.fromMillisecondsSinceEpoch(
        (waktu * 1000).round(),
      );

      return !tanggal.isBefore(awal) && !tanggal.isAfter(sekarang);
    }).toList();

    if (valid.isEmpty) return [];

    final nilaiList = valid.map((item) => _angka(item[field])!).toList();

    final minimum = nilaiList.reduce(
      (a, b) => a < b ? a : b,
    );
    final maksimum = nilaiList.reduce(
      (a, b) => a > b ? a : b,
    );

    return valid.map((item) {
      final waktu = _angka(item['t'])!;
      final nilai = _angka(item[field])!;

      final tanggal = DateTime.fromMillisecondsSinceEpoch(
        (waktu * 1000).round(),
      );

      final x = tanggal.difference(awal).inSeconds / 3600;
      final y = maksimum == minimum
          ? 50.0
          : ((nilai - minimum) / (maksimum - minimum)) * 100;

      return FlSpot(x, y);
    }).toList();
  }

  String _rentang(
    List<Map<String, dynamic>> data,
    String field,
    String satuan,
  ) {
    final nilai =
        data.map((item) => _angka(item[field])).whereType<double>().toList();

    if (nilai.isEmpty) return 'Belum tersedia';

    final minimum = nilai.reduce((a, b) => a < b ? a : b);
    final maksimum = nilai.reduce((a, b) => a > b ? a : b);

    return '${minimum.toStringAsFixed(1).replaceAll('.', ',')}'
        ' – ${maksimum.toStringAsFixed(1).replaceAll('.', ',')} $satuan';
  }

  Widget _grafik(Map<String, dynamic> dashboard) {
    final raw = dashboard['grafik_24_jam'];

    final data = raw is List
        ? raw
            .whereType<Map>()
            .map((item) => Map<String, dynamic>.from(item))
            .toList()
        : <Map<String, dynamic>>[];

    final sekarang = DateTime.now();

    final titikAir = _buatTitik(data, 'air', sekarang);
    final titikAdc = _buatTitik(data, 'adc', sekarang);

    if (titikAir.isEmpty && titikAdc.isEmpty) {
      return _kartu(
        judul: 'Grafik ketinggian dan kekeruhan air, 24 jam terakhir',
        isi: Padding(
          padding: const EdgeInsets.symmetric(vertical: 22),
          child: Center(
            child: Text(
              'Belum ada pembacaan dalam 24 jam terakhir.\n'
              'Grafik akan terisi ketika tersedia data sensor numerik.',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: _warnaSekunder,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ),
      );
    }

    final garis = <LineChartBarData>[];

    if (titikAir.isNotEmpty) {
      garis.add(
        LineChartBarData(
          spots: titikAir,
          isCurved: false,
          color: airColor,
          barWidth: 2.5,
          dotData: FlDotData(show: titikAir.length == 1),
          belowBarData: BarAreaData(show: false),
        ),
      );
    }

    if (titikAdc.isNotEmpty) {
      garis.add(
        LineChartBarData(
          spots: titikAdc,
          isCurved: false,
          color: adcColor,
          barWidth: 2.5,
          dotData: FlDotData(show: titikAdc.length == 1),
          belowBarData: BarAreaData(show: false),
        ),
      );
    }

    return _kartu(
      judul: 'Grafik ketinggian dan kekeruhan air, 24 jam terakhir',
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Skala tiap garis dihitung sendiri, jadi bandingkan '
            'pola perubahan, bukan tinggi garis.',
            style: TextStyle(
              color: _warnaSekunder,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 18),
          SizedBox(
            height: 190,
            child: LineChart(
              LineChartData(
                minX: 0,
                maxX: 24,
                minY: 0,
                maxY: 100,
                gridData: FlGridData(
                  show: true,
                  drawVerticalLine: false,
                  horizontalInterval: 50,
                  getDrawingHorizontalLine: (value) {
                    return FlLine(
                      color: _warnaGaris.withValues(alpha: 0.35),
                      strokeWidth: 1,
                    );
                  },
                ),
                borderData: FlBorderData(show: false),
                titlesData: FlTitlesData(
                  leftTitles: const AxisTitles(
                    sideTitles: SideTitles(showTitles: false),
                  ),
                  rightTitles: const AxisTitles(
                    sideTitles: SideTitles(showTitles: false),
                  ),
                  topTitles: const AxisTitles(
                    sideTitles: SideTitles(showTitles: false),
                  ),
                  bottomTitles: AxisTitles(
                    sideTitles: SideTitles(
                      showTitles: true,
                      interval: 12,
                      reservedSize: 28,
                      getTitlesWidget: (value, meta) {
                        if (value == 0) {
                          return Text(
                            '24 jam lalu',
                            style: TextStyle(
                              color: _warnaSekunder,
                              fontSize: 9,
                              fontWeight: FontWeight.w600,
                            ),
                          );
                        }
                        if (value == 12) {
                          return Text(
                            '12 jam',
                            style: TextStyle(
                              color: _warnaSekunder,
                              fontSize: 9,
                              fontWeight: FontWeight.w600,
                            ),
                          );
                        }
                        if (value == 24) {
                          return Text(
                            'Sekarang',
                            style: TextStyle(
                              color: _warnaSekunder,
                              fontSize: 9,
                              fontWeight: FontWeight.w600,
                            ),
                          );
                        }
                        return const SizedBox.shrink();
                      },
                    ),
                  ),
                ),
                lineBarsData: garis,
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (titikAir.isNotEmpty)
            _legenda(
              airColor,
              'Ketinggian: ${_rentang(data, 'air', 'cm')}',
            ),
          if (titikAdc.isNotEmpty)
            _legenda(
              adcColor,
              'ADC: ${_rentang(data, 'adc', '')}',
            ),
          const SizedBox(height: 8),
          Text(
            '${data.length} pembacaan tersedia dalam data grafik.',
            style: TextStyle(
              color: _warnaSekunder,
              fontSize: 10,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _legenda(Color warna, String teks) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 9),
      child: Row(
        children: [
          Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(
              color: warna,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              teks,
              style: TextStyle(
                color: _warnaSekunder,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuSampah(Map<String, dynamic> terbaru) {
    final kelas = terbaru['kelas']?.toString().toUpperCase();
    final risiko = terbaru['prob_berisiko'];
    final confidence = terbaru['confidence'];
    final waktu = terbaru['waktu_prediksi'] ?? terbaru['at'];

    final tingkat = risiko != null
        ? _formatPersentase(risiko)
        : _nilai(terbaru['level_sampah']);

    return _kartu(
      judul: 'Tingkat penumpukan sampah',
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            tingkat,
            style: TextStyle(
              color: _warnaTeks,
              fontSize: 30,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 10),
          if (kelas != null && kelas.isNotEmpty) ...[
            Text.rich(
              TextSpan(
                style: TextStyle(
                  color: _warnaSekunder,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
                children: [
                  const TextSpan(text: 'Klasifikasi CNN: '),
                  TextSpan(
                    text: kelas,
                    style: TextStyle(
                      color: _warnaTeks,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  if (confidence != null) ...[
                    const TextSpan(text: ' · Confidence: '),
                    TextSpan(
                      text: _formatPersentase(confidence),
                      style: TextStyle(
                        color: _warnaTeks,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                  if (waktu != null) ...[
                    const TextSpan(text: ' · Waktu: '),
                    TextSpan(
                      text: _waktu(waktu),
                      style: TextStyle(
                        color: _warnaTeks,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ] else
            Text(
              'Hasil analisis CNN belum tersedia untuk pembacaan terakhir.',
              style: TextStyle(
                color: _warnaSekunder,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
        ],
      ),
    );
  }

  Widget _tampilan(Map<String, dynamic> dashboard) {
    final rawTerbaru = dashboard['terbaru'];

    if (rawTerbaru is! Map) {
      return Center(
        child: Text(
          'Data pemantauan terbaru belum tersedia.',
          style: TextStyle(
            color: _warnaSekunder,
            fontWeight: FontWeight.w600,
          ),
        ),
      );
    }

    final terbaru = Map<String, dynamic>.from(rawTerbaru);

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
      children: [
        _kartuKetinggian(terbaru),
        const SizedBox(height: 16),
        _grafik(dashboard),
        const SizedBox(height: 16),
        _kartuSampah(terbaru),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
      backgroundColor: colors.surfaceContainerLowest,
      appBar: AppBar(
        backgroundColor: _modeGelap ? colors.surface : navy,
        foregroundColor: _modeGelap ? colors.onSurface : Colors.white,
        elevation: 0,
        title: const Text(
          'Ketinggian Air',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
        actions: [
          IconButton(
            onPressed: _muatUlang,
            icon: const Icon(Icons.refresh),
            tooltip: 'Muat ulang',
          ),
        ],
      ),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return Center(
              child: CircularProgressIndicator(color: colors.primary),
            );
          }

          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      Icons.cloud_off_outlined,
                      color: colors.onSurfaceVariant,
                      size: 42,
                    ),
                    const SizedBox(height: 12),
                    Text(
                      'Gagal mengambil data pemantauan.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: colors.onSurface,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      snapshot.error.toString(),
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: _muatUlang,
                      child: const Text('Coba lagi'),
                    ),
                  ],
                ),
              ),
            );
          }

          if (!snapshot.hasData) {
            return Center(
              child: Text(
                'Data pemantauan belum tersedia.',
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                  fontWeight: FontWeight.w600,
                ),
              ),
            );
          }

          return _tampilan(snapshot.data!);
        },
      ),
    );
  }
}
