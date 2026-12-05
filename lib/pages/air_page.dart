import 'package:firebase_database/firebase_database.dart';
import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';

import '../services/dashboard_service.dart';
import '../widgets/dashboard/kartu_pemantauan_sensor.dart';

class AirPage extends StatefulWidget {
  const AirPage({super.key});

  @override
  State<AirPage> createState() => _AirPageState();
}

class _AirPageState extends State<AirPage> {
  static const Color navy = Color(0xFF00007A);
  static const Color background = Color(0xFFEEF0FA);
  static const Color muted = Color(0xFF5B6192);
  static const Color airColor = Color(0xFF2563EB);
  static const Color adcColor = Color(0xFF16A6A1);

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

  Widget _tampilanMemuat() {
    return const Center(
      child: CircularProgressIndicator(color: navy),
    );
  }

  Widget _tampilanError(String pesan) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              color: navy,
              size: 42,
            ),
            const SizedBox(height: 12),
            const Text(
              'Gagal mengambil data sensor Air',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: navy,
                fontWeight: FontWeight.bold,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              pesan,
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: muted,
                fontSize: 12,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _kartu({
    required String judul,
    required Widget isi,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            judul,
            style: const TextStyle(
              color: navy,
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
    String label,
    String nilai,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                color: muted,
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: navy,
                fontSize: 13,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuSensorLangsung(Map<dynamic, dynamic> sensor) {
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
        const Text(
          'Pemantauan Sensor Langsung',
          style: TextStyle(
            color: navy,
            fontSize: 17,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Informasi kondisi ketinggian dan kekeruhan air secara langsung.',
          style: TextStyle(
            color: muted,
            fontSize: 13,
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

    final nilaiList = dataValid.map((item) => _angka(item[field])!).toList();

    final minimum = nilaiList.reduce(
      (a, b) => a < b ? a : b,
    );

    final maksimum = nilaiList.reduce(
      (a, b) => a > b ? a : b,
    );

    return dataValid.map((item) {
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
    DateTime sekarang,
  ) {
    final data24Jam = _data24Jam(data, sekarang);

    final nilai = data24Jam
        .map((item) => _angka(item[field]))
        .whereType<double>()
        .toList();

    if (nilai.isEmpty) return 'Belum tersedia';

    final minimum = nilai.reduce(
      (a, b) => a < b ? a : b,
    );

    final maksimum = nilai.reduce(
      (a, b) => a > b ? a : b,
    );

    final hasil = '${minimum.toStringAsFixed(1).replaceAll('.', ',')}'
        ' – ${maksimum.toStringAsFixed(1).replaceAll('.', ',')}';

    return satuan.isEmpty ? hasil : '$hasil $satuan';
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
              style: const TextStyle(
                color: muted,
                fontSize: 11,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _grafikParameter({
    required List<Map<String, dynamic>> data,
    required String judul,
    required String field,
    required String label,
    required String satuan,
    required Color warna,
    required DateTime sekarang,
  }) {
    final titik = _buatTitik(data, field, sekarang);

    return _kartu(
      judul: judul,
      isi: titik.isEmpty
          ? const Padding(
              padding: EdgeInsets.symmetric(vertical: 22),
              child: Center(
                child: Text(
                  'Belum ada pembacaan numerik dalam 24 jam terakhir.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: muted,
                    fontSize: 12,
                  ),
                ),
              ),
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  height: 190,
                  child: LineChart(
                    LineChartData(
                      minX: 0,
                      maxX: 24,
                      minY: 0,
                      maxY: 100,
                      gridData: const FlGridData(
                        show: true,
                        drawVerticalLine: false,
                        horizontalInterval: 50,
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
                              String teks;

                              if (value == 0) {
                                teks = '24j';
                              } else if (value == 12) {
                                teks = '12j';
                              } else if (value == 24) {
                                teks = 'Kini';
                              } else {
                                return const SizedBox.shrink();
                              }

                              return SideTitleWidget(
                                meta: meta,
                                child: Text(
                                  teks,
                                  style: const TextStyle(
                                    color: muted,
                                    fontSize: 10,
                                  ),
                                ),
                              );
                            },
                          ),
                        ),
                      ),
                      lineBarsData: [
                        LineChartBarData(
                          spots: titik,
                          isCurved: false,
                          color: warna,
                          barWidth: 2.5,
                          dotData: FlDotData(
                            show: titik.length == 1,
                          ),
                          belowBarData: BarAreaData(show: false),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                _legenda(
                  warna,
                  '$label: ${_rentang(data, field, satuan, sekarang)}',
                ),
                Text(
                  '${titik.length} pembacaan tersedia dalam 24 jam terakhir.',
                  style: const TextStyle(
                    color: muted,
                    fontSize: 10,
                  ),
                ),
              ],
            ),
    );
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

    return Column(
      children: [
        _grafikParameter(
          data: data,
          judul: 'Tren Ketinggian Air',
          field: 'air',
          label: 'Ketinggian Air',
          satuan: 'cm',
          warna: airColor,
          sekarang: sekarang,
        ),
        const SizedBox(height: 16),
        _grafikParameter(
          data: data,
          judul: 'Tren Kekeruhan Air',
          field: 'adc',
          label: 'Nilai ADC',
          satuan: '',
          warna: adcColor,
          sekarang: sekarang,
        ),
        const SizedBox(height: 8),
        const Padding(
          padding: EdgeInsets.symmetric(horizontal: 4),
          child: Text(
            'Catatan: Nilai NTU belum tersedia karena sensor kekeruhan '
            'belum dikalibrasi. Grafik kekeruhan menggunakan pembacaan ADC.',
            style: TextStyle(
              color: muted,
              fontSize: 10,
              fontStyle: FontStyle.italic,
            ),
          ),
        ),
      ],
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
      judul: 'Tingkat Penumpukan Sampah',
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            tingkat,
            style: const TextStyle(
              color: navy,
              fontSize: 30,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 10),
          if (kelas != null && kelas.isNotEmpty) ...[
            Text(
              'Klasifikasi CNN: $kelas',
              style: const TextStyle(
                color: navy,
                fontSize: 12,
                fontWeight: FontWeight.w700,
              ),
            ),
            if (confidence != null)
              _barisSensor(
                'Confidence',
                _formatPersentase(confidence),
              ),
            if (waktu != null)
              _barisSensor(
                'Waktu analisis',
                _waktu(waktu),
              ),
          ] else
            const Text(
              'Hasil analisis CNN belum tersedia untuk pembacaan terakhir.',
              style: TextStyle(
                color: muted,
                fontSize: 12,
              ),
            ),
        ],
      ),
    );
  }

  Widget _bagianDataWebsite() {
    return FutureBuilder<Map<String, dynamic>>(
      future: _futureDashboard,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return _kartu(
            judul: 'Data Pemantauan Website',
            isi: const Center(
              child: Padding(
                padding: EdgeInsets.all(18),
                child: CircularProgressIndicator(color: navy),
              ),
            ),
          );
        }

        if (snapshot.hasError) {
          return _kartu(
            judul: 'Data Pemantauan Website',
            isi: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Grafik dan analisis CNN gagal dimuat.',
                  style: TextStyle(
                    color: muted,
                    fontSize: 12,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  snapshot.error.toString(),
                  style: const TextStyle(
                    color: muted,
                    fontSize: 11,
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
            judul: 'Data Pemantauan Website',
            isi: const Text(
              'Data website belum tersedia.',
              style: TextStyle(color: muted, fontSize: 12),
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
            _grafik(dashboard),
            const SizedBox(height: 16),
            _kartuSampah(terbaru),
          ],
        );
      },
    );
  }

  Widget _tampilanAir(Map<dynamic, dynamic> sensor) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
      children: [
        _kartuSensorLangsung(sensor),
        const SizedBox(height: 20),
        const Text(
          'Grafik Pemantauan',
          style: TextStyle(
            color: navy,
            fontSize: 17,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 12),
        _bagianDataWebsite(),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: background,
      appBar: AppBar(
        backgroundColor: navy,
        foregroundColor: Colors.white,
        elevation: 0,
        title: const Text(
          'Pemantauan Air',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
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
            return _tampilanMemuat();
          }

          if (snapshot.hasError) {
            return _tampilanError(
              snapshot.error.toString(),
            );
          }

          final rawSensor = snapshot.data?.snapshot.value;

          if (rawSensor is! Map) {
            return _tampilanError(
              'Data sensor Firebase tidak tersedia.',
            );
          }

          final sensor = Map<dynamic, dynamic>.from(rawSensor);

          return _tampilanAir(sensor);
        },
      ),
    );
  }
}
