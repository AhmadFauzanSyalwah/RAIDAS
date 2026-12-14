import 'package:firebase_database/firebase_database.dart';
import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';

import '../services/dashboard_service.dart';
import '../widgets/dashboard/kartu_pemantauan_sensor.dart';
import '../widgets/navigation/raidas_drawer_key.dart';

class AirPage extends StatefulWidget {
  const AirPage({super.key});

  @override
  State<AirPage> createState() => _AirPageState();
}

class _AirPageState extends State<AirPage> {
  static const Color adcColor = Color(0xFFFFA000);
  static const Color navy = Color(0xFF2962DF);

  final DashboardService _service = DashboardService();

  late Future<Map<String, dynamic>> _futureDashboard;

  @override
  void initState() {
    super.initState();
    _futureDashboard = _service.getDashboard();
  }

  void _muatUlang() {
    setState(() {
      _futureDashboard = _service.getDashboard();
    });
  }

  String _nilai(
    dynamic value, {
    String kosong = 'Belum tersedia',
  }) {
    if (value == null || value.toString().trim().isEmpty) {
      return kosong;
    }

    return value.toString();
  }

  double? _angka(dynamic value) {
    if (value is num) return value.toDouble();
    return double.tryParse(value?.toString() ?? '');
  }

  String _formatAngka(
    dynamic value, {
    int desimal = 1,
  }) {
    final angka = _angka(value);

    if (angka == null) return _nilai(value);

    return angka.toStringAsFixed(desimal).replaceAll('.', ',');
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

  Widget _tampilanMemuat(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Center(
      child: CircularProgressIndicator(
        color: colors.primary,
      ),
    );
  }

  Widget _tampilanError(BuildContext context, String pesan) {
    final colors = Theme.of(context).colorScheme;

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.cloud_off_outlined,
              color: colors.primary,
              size: 42,
            ),
            const SizedBox(height: 12),
            Text(
              'Gagal mengambil data sensor Air',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colors.onSurface,
                fontWeight: FontWeight.bold,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              pesan,
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _kartu({
    required BuildContext context,
    required String judul,
    required Widget isi,
  }) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: colors.outlineVariant.withValues(
            alpha: isDark ? 0.65 : 0.8,
          ),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: isDark ? 0.12 : 0.04,
            ),
            blurRadius: isDark ? 8 : 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            judul,
            style: TextStyle(
              color: colors.onSurface,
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

  Widget _barisSensor(
    BuildContext context,
    String label,
    String nilai,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                color: colors.onSurfaceVariant,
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
                color: colors.onSurface,
                fontSize: 13,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuSensorLangsung(
    BuildContext context,
    Map<dynamic, dynamic> sensor,
  ) {
    final colors = Theme.of(context).colorScheme;

    final rawTinggi = sensor['ketinggian_air'];
    final rawKeruh = sensor['kekeruhan_air'];

    final tinggi = rawTinggi is Map
        ? Map<dynamic, dynamic>.from(rawTinggi)
        : <dynamic, dynamic>{};

    final keruh = rawKeruh is Map
        ? Map<dynamic, dynamic>.from(rawKeruh)
        : <dynamic, dynamic>{};

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Pemantauan Sensor Langsung',
          style: TextStyle(
            color: colors.onSurface,
            fontSize: 17,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          'Informasi kondisi ketinggian dan kekeruhan air secara langsung.',
          style: TextStyle(
            color: colors.onSurfaceVariant,
            fontSize: 13,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 16),
        KartuPemantauanSensor(
          ketinggianAir: _formatAngka(
            tinggi['tinggi_air_cm'],
          ),
          statusSensorAir: _nilai(
            tinggi['status_sensor'],
          ),
          kategoriAir: _nilai(
            tinggi['status_air'],
          ),
          nilaiKekeruhan: _formatAngka(
            keruh['nilai_adc'],
            desimal: 0,
          ),
          teganganAdc: _formatAngka(
            keruh['tegangan_adc'],
            desimal: 3,
          ),
          statusSensorKekeruhan: _nilai(
            keruh['status_kekeruhan'],
          ),
          nilaiNtu: _formatAngka(
            keruh['nilai_ntu'],
            desimal: 2,
          ),
          statusKalibrasi: _nilai(
            keruh['status_kalibrasi'],
          ),
        ),
      ],
    );
  }

  List<Map<String, dynamic>> _data24Jam(
    List<Map<String, dynamic>> data,
    DateTime sekarang,
  ) {
    final awal = sekarang.subtract(const Duration(hours: 24));

    final hasil = data.where((item) {
      final waktu = _angka(item['t']);

      if (waktu == null) return false;

      final tanggal = DateTime.fromMillisecondsSinceEpoch(
        (waktu * 1000).round(),
      );

      return !tanggal.isBefore(awal) && !tanggal.isAfter(sekarang);
    }).toList();

    hasil.sort((a, b) {
      return (_angka(a['t']) ?? 0).compareTo(_angka(b['t']) ?? 0);
    });

    return hasil;
  }

  List<FlSpot> _buatTitik(
    List<Map<String, dynamic>> data,
    String field,
    DateTime sekarang,
  ) {
    final awal = sekarang.subtract(const Duration(hours: 24));

    final dataValid = _data24Jam(data, sekarang)
        .where((item) => _angka(item[field]) != null)
        .toList();

    if (dataValid.isEmpty) return [];

    return dataValid.map((item) {
      final waktu = _angka(item['t'])!;
      final nilai = _angka(item[field])!;

      final tanggal = DateTime.fromMillisecondsSinceEpoch(
        (waktu * 1000).round(),
      );

      final x = tanggal.difference(awal).inSeconds / 3600;

      return FlSpot(x, nilai);
    }).toList();
  }

  Widget _labelGrafik(
    Color warna,
    String teks,
    ColorScheme colors,
  ) {
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: 12,
        vertical: 9,
      ),
      decoration: BoxDecoration(
        color: warna.withValues(alpha: 0.10),
        borderRadius: BorderRadius.circular(30),
        border: Border.all(
          color: warna.withValues(alpha: 0.30),
        ),
      ),
      child: Row(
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
          Text(
            teks,
            style: TextStyle(
              color: colors.onSurface,
              fontWeight: FontWeight.w700,
              fontSize: 11,
            ),
          ),
        ],
      ),
    );
  }

  Widget _grafikParameter({
    required BuildContext context,
    required List<Map<String, dynamic>> data,
    required String judul,
    required String field,
    required String label,
    required String satuan,
    required Color warna,
    required DateTime sekarang,
    required String status,
  }) {
    final colors = Theme.of(context).colorScheme;
    final titik = _buatTitik(data, field, sekarang);

    if (titik.isEmpty) {
      return _kartu(
        context: context,
        judul: judul,
        isi: Padding(
          padding: const EdgeInsets.symmetric(vertical: 35),
          child: Center(
            child: Text(
              'Belum ada pembacaan numerik dalam 24 jam terakhir.',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ),
      );
    }

    final nilai = titik.map((e) => e.y).toList();

    final minimum = nilai.reduce((a, b) => a < b ? a : b);
    final maksimum = nilai.reduce((a, b) => a > b ? a : b);

    final rentang = maksimum - minimum;

    final paddingY = rentang == 0
        ? (maksimum.abs() * 0.15).clamp(1.0, double.infinity).toDouble()
        : rentang * 0.15;

    final minY = (minimum - paddingY).clamp(0.0, double.infinity).toDouble();

    final maxY = maksimum + paddingY;

    final intervalY = (maxY - minY) / 4;
    final intervalAman = intervalY <= 0 ? 1.0 : intervalY;

    final angkaTerbaru = titik.last.y;

    String formatNilai(double angka) {
      return angka.toStringAsFixed(2).replaceAll('.', ',');
    }

    return _kartu(
      context: context,
      judul: judul,
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            height: 230,
            child: LineChart(
              LineChartData(
                minX: 0,
                maxX: 24,
                minY: minY,
                maxY: maxY,
                clipData: const FlClipData.all(),
                gridData: FlGridData(
                  show: true,
                  drawVerticalLine: false,
                  horizontalInterval: intervalAman,
                  getDrawingHorizontalLine: (value) {
                    return FlLine(
                      color: colors.outlineVariant.withValues(
                        alpha: 0.55,
                      ),
                      strokeWidth: 1,
                    );
                  },
                ),
                borderData: FlBorderData(
                  show: false,
                ),
                titlesData: FlTitlesData(
                  leftTitles: AxisTitles(
                    sideTitles: SideTitles(
                      showTitles: true,
                      reservedSize: 48,
                      interval: intervalAman,
                      getTitlesWidget: (value, meta) {
                        return SideTitleWidget(
                          meta: meta,
                          child: Text(
                            value.toStringAsFixed(
                              value.abs() < 10 ? 1 : 0,
                            ),
                            style: TextStyle(
                              color: colors.onSurfaceVariant,
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                  rightTitles: const AxisTitles(
                    sideTitles: SideTitles(
                      showTitles: false,
                    ),
                  ),
                  topTitles: const AxisTitles(
                    sideTitles: SideTitles(
                      showTitles: false,
                    ),
                  ),
                  bottomTitles: AxisTitles(
                    sideTitles: SideTitles(
                      showTitles: true,
                      interval: 6,
                      reservedSize: 30,
                      getTitlesWidget: (value, meta) {
                        String teks;

                        switch (value.toInt()) {
                          case 0:
                            teks = '24j';
                            break;
                          case 6:
                            teks = '18j';
                            break;
                          case 12:
                            teks = '12j';
                            break;
                          case 18:
                            teks = '6j';
                            break;
                          case 24:
                            teks = 'Kini';
                            break;
                          default:
                            return const SizedBox.shrink();
                        }

                        return SideTitleWidget(
                          meta: meta,
                          child: Text(
                            teks,
                            style: TextStyle(
                              color: colors.onSurfaceVariant,
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        );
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
                          '${formatNilai(spot.y)}'
                          '${satuan.isEmpty ? '' : ' $satuan'}',
                          const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 12,
                          ),
                        );
                      }).toList();
                    },
                  ),
                ),
                lineBarsData: [
                  LineChartBarData(
                    spots: titik,
                    isCurved: true,
                    curveSmoothness: 0.2,
                    preventCurveOverShooting: true,
                    color: warna,
                    barWidth: 3,
                    isStrokeCapRound: true,
                    dotData: FlDotData(
                      show: true,
                      getDotPainter: (spot, percent, bar, index) {
                        return FlDotCirclePainter(
                          radius: 3.5,
                          color: warna,
                          strokeWidth: 1.5,
                          strokeColor: colors.surface,
                        );
                      },
                    ),
                    belowBarData: BarAreaData(
                      show: true,
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [
                          warna.withValues(alpha: 0.30),
                          warna.withValues(alpha: 0.02),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 14),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              _labelGrafik(
                warna,
                'Angka: ${formatNilai(angkaTerbaru)}'
                '${satuan.isEmpty ? '' : ' $satuan'}',
                colors,
              ),
              _labelGrafik(
                colors.primary,
                'Status: $status',
                colors,
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            '${titik.length} pembacaan dalam 24 jam terakhir.',
            style: TextStyle(
              color: colors.onSurfaceVariant,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _grafik(
    BuildContext context,
    Map<String, dynamic> dashboard,
    Map<dynamic, dynamic> sensor,
  ) {
    final raw = dashboard['grafik_24_jam'];

    final data = raw is List
        ? raw
            .whereType<Map>()
            .map((item) => Map<String, dynamic>.from(item))
            .toList()
        : <Map<String, dynamic>>[];

    final sekarang = DateTime.now();

    const warnaAir = Color(0xFF35BDF2);
    const warnaKeruh = adcColor;

    final rawTinggi = sensor['ketinggian_air'];
    final rawKeruh = sensor['kekeruhan_air'];

    final tinggi = rawTinggi is Map
        ? Map<dynamic, dynamic>.from(rawTinggi)
        : <dynamic, dynamic>{};

    final keruh = rawKeruh is Map
        ? Map<dynamic, dynamic>.from(rawKeruh)
        : <dynamic, dynamic>{};

    return Column(
      children: [
        _grafikParameter(
          context: context,
          data: data,
          judul: 'Tren Ketinggian Air',
          field: 'air',
          label: 'Ketinggian Air',
          satuan: 'cm',
          warna: warnaAir,
          sekarang: sekarang,
          status: _nilai(tinggi['status_sensor']),
        ),
        const SizedBox(height: 16),
        _grafikParameter(
          context: context,
          data: data,
          judul: 'Tren Tingkat Kekeruhan',
          field: 'adc',
          label: 'Kekeruhan',
          satuan: 'ADC',
          warna: warnaKeruh,
          sekarang: sekarang,
          status: _nilai(
            keruh['status_sensor'] ?? keruh['status_kekeruhan'],
          ),
        ),
      ],
    );
  }

  Widget _kartuSampah(
    BuildContext context,
    Map<String, dynamic> terbaru,
  ) {
    final colors = Theme.of(context).colorScheme;

    final kelas = terbaru['kelas']?.toString().toUpperCase();
    final risiko = terbaru['prob_berisiko'];
    final confidence = terbaru['confidence'];
    final waktu = terbaru['waktu_prediksi'] ?? terbaru['at'];

    final tingkat = risiko != null
        ? _formatPersentase(risiko)
        : _nilai(terbaru['level_sampah']);

    return _kartu(
      context: context,
      judul: 'Tingkat Penumpukan Sampah',
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            tingkat,
            style: TextStyle(
              color: colors.onSurface,
              fontSize: 30,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 10),
          if (kelas != null && kelas.isNotEmpty) ...[
            Text(
              'Klasifikasi CNN: $kelas',
              style: TextStyle(
                color: colors.onSurface,
                fontSize: 12,
                fontWeight: FontWeight.w700,
              ),
            ),
            if (confidence != null)
              _barisSensor(
                context,
                'Confidence',
                _formatPersentase(confidence),
              ),
            if (waktu != null)
              _barisSensor(
                context,
                'Waktu analisis',
                _waktu(waktu),
              ),
          ] else
            Text(
              'Hasil analisis CNN belum tersedia untuk pembacaan terakhir.',
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
        ],
      ),
    );
  }

  Widget _bagianDataWebsite(
    BuildContext context,
    Map<dynamic, dynamic> sensor,
  ) {
    final colors = Theme.of(context).colorScheme;

    return FutureBuilder<Map<String, dynamic>>(
      future: _futureDashboard,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return _kartu(
            context: context,
            judul: 'Data Pemantauan Website',
            isi: Center(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: CircularProgressIndicator(
                  color: colors.primary,
                ),
              ),
            ),
          );
        }

        if (snapshot.hasError) {
          return _kartu(
            context: context,
            judul: 'Data Pemantauan Website',
            isi: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Grafik dan analisis CNN gagal dimuat.',
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  snapshot.error.toString(),
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 12),
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: _muatUlang,
                    icon: const Icon(Icons.refresh),
                    label: const Text('Coba lagi'),
                  ),
                ),
              ],
            ),
          );
        }

        if (!snapshot.hasData) {
          return _kartu(
            context: context,
            judul: 'Data Pemantauan Website',
            isi: Text(
              'Data website belum tersedia.',
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          );
        }

        final dashboard = snapshot.data!;
        final rawTerbaru = dashboard['terbaru'];

        final terbaru = rawTerbaru is Map
            ? Map<String, dynamic>.from(rawTerbaru)
            : <String, dynamic>{};

        return Column(
          children: [
            _grafik(context, dashboard, sensor),
            const SizedBox(height: 16),
            _kartuSampah(context, terbaru),
          ],
        );
      },
    );
  }

  Widget _tampilanAir(
    BuildContext context,
    Map<dynamic, dynamic> sensor,
  ) {
    final colors = Theme.of(context).colorScheme;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
      children: [
        _kartuSensorLangsung(context, sensor),
        const SizedBox(height: 20),
        Text(
          'Grafik Pemantauan',
          style: TextStyle(
            color: colors.onSurface,
            fontSize: 17,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 12),
        _bagianDataWebsite(context, sensor),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      appBar: AppBar(
        backgroundColor: isDark ? colors.surface : navy,
        foregroundColor: isDark ? colors.onSurface : Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        leading: IconButton(
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
          icon: const Icon(Icons.menu_rounded),
          tooltip: 'Buka menu',
        ),
        title: Text(
          'Pemantauan Air',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: isDark ? colors.onSurface : Colors.white,
          ),
        ),
        actions: [
          IconButton(
            onPressed: _muatUlang,
            icon: const Icon(Icons.refresh),
            tooltip: 'Muat ulang data website',
          ),
        ],
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: FirebaseDatabase.instance.ref('RAIDAS').onValue,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return _tampilanMemuat(context);
          }

          if (snapshot.hasError) {
            return _tampilanError(
              context,
              snapshot.error.toString(),
            );
          }

          final rawSensor = snapshot.data?.snapshot.value;

          if (rawSensor is! Map) {
            return _tampilanError(
              context,
              'Data sensor Firebase tidak tersedia.',
            );
          }

          final sensor = Map<dynamic, dynamic>.from(rawSensor);

          return _tampilanAir(context, sensor);
        },
      ),
    );
  }
}
