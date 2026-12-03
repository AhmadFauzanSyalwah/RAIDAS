import 'package:flutter/material.dart';
import '../services/dashboard_service.dart';
import '../widgets/dashboard/bagian_judul.dart';
import '../widgets/dashboard/kartu_sensor.dart';
import '../widgets/dashboard/baris_rincian.dart';
import '../widgets/dashboard/kartu_pembaruan.dart';
import '../widgets/dashboard/kartu_status_saluran.dart';
import '../widgets/dashboard/kartu_riwayat_aktivitas.dart';
import '../widgets/dashboard/kartu_cnn.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  late Future<Map<String, dynamic>> _dashboardFuture;

  String? _cnnTimestampTerakhir;
  bool _cnnDataBaru = false;
  bool _cnnSudahDiterima = false;

  DateTime? _waktuPembaruan;
  bool _isRefreshing = false;

  static const Color navy = Color(0xFF142D59);
  static const Color background = Color(0xFFF3F6FC);

  @override
  void initState() {
    super.initState();
    _muatDashboard();
  }

  void _muatDashboard() {
    _dashboardFuture = DashboardService().getDashboard().then((data) {
      _periksaPerubahanCNN(data);
      _waktuPembaruan = DateTime.now();
      return data;
    });
  }

  String? _ambilIdentitasCNN(Map<String, dynamic> data) {
    final rawTerbaru = data['terbaru'];

    if (rawTerbaru is! Map) return null;

    final terbaru = Map<String, dynamic>.from(rawTerbaru);
    final waktu = terbaru['waktu_prediksi'] ?? terbaru['at'];

    if (waktu == null) return null;

    return waktu.toString();
  }

  void _periksaPerubahanCNN(Map<String, dynamic> data) {
    final identitasCNN = _ambilIdentitasCNN(data);

    if (identitasCNN == null) return;

    if (!_cnnSudahDiterima) {
      _cnnTimestampTerakhir = identitasCNN;
      _cnnSudahDiterima = true;
      _cnnDataBaru = false;
    } else if (identitasCNN != _cnnTimestampTerakhir) {
      _cnnTimestampTerakhir = identitasCNN;
      _cnnDataBaru = true;
    } else {
      _cnnDataBaru = false;
    }
  }

  Future<void> _refreshDashboard() async {
    if (!mounted || _isRefreshing) return;

    _isRefreshing = true;

    try {
      final futureBaru = DashboardService().getDashboard();

      setState(() {
        _dashboardFuture = futureBaru.then((data) {
          _periksaPerubahanCNN(data);
          _waktuPembaruan = DateTime.now();
          return data;
        });
      });

      await _dashboardFuture;
    } catch (_) {
      // Error ditampilkan oleh FutureBuilder.
    } finally {
      _isRefreshing = false;
    }
  }

  String _nilai(dynamic value, {String kosong = 'Belum tersedia'}) {
    if (value == null || value.toString().trim().isEmpty) {
      return kosong;
    }

    return value.toString();
  }

  String _waktu(dynamic value) {
    if (value == null) return 'Belum ada data';

    final tanggal = DateTime.tryParse(value.toString());

    if (tanggal == null) return value.toString();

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

    return '${lokal.day} ${bulan[lokal.month - 1]} '
        '${lokal.year}, '
        '${lokal.hour.toString().padLeft(2, '0')}.'
        '${lokal.minute.toString().padLeft(2, '0')}';
  }

  String _persentase(dynamic value) {
    if (value == null) return 'Belum tersedia';

    final angka = double.tryParse(value.toString());

    if (angka == null) return value.toString();

    final hasil = angka.abs() <= 1 ? angka * 100 : angka;

    return '${hasil.toStringAsFixed(1).replaceAll('.', ',')}%';
  }

  Widget _tampilanDashboard(Map<String, dynamic> data) {
    final rawTerbaru = data['terbaru'];

    final terbaru = rawTerbaru is Map
        ? Map<String, dynamic>.from(rawTerbaru)
        : <String, dynamic>{};

    final status = _nilai(terbaru['status']);
    final waktu = _waktuPembaruan;

    final riwayat =
        data['riwayat'] is List ? data['riwayat'] as List : <dynamic>[];

    final kelas = terbaru['kelas'];

    final sampah = kelas != null
        ? kelas.toString().toUpperCase()
        : _nilai(
            terbaru['level_sampah'],
            kosong: 'Belum dianalisis',
          );

    final confidence = terbaru['confidence'] != null
        ? _persentase(terbaru['confidence'])
        : null;

    return RefreshIndicator(
      onRefresh: _refreshDashboard,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
        children: [
          KartuStatusSaluran(status: status),
          const BagianJudul(judul: 'Pembaruan terakhir'),
          KartuPembaruan(
            waktu: _waktu(waktu),
            adaData: terbaru.isNotEmpty,
          ),
          const BagianJudul(judul: 'Pemantauan sensor'),
          KartuSensor(
            ikon: Icons.water,
            judul: 'Ketinggian air',
            nilai: _nilai(terbaru['air']),
            satuan: ' cm',
            rincian: [
              BarisRincian(
                label: 'Status sensor',
                nilai: _nilai(terbaru['status_sensor_air']),
              ),
              BarisRincian(
                label: 'Kategori',
                nilai: _nilai(terbaru['level_air']),
              ),
            ],
          ),
          const SizedBox(height: 12),
          KartuSensor(
            ikon: Icons.opacity,
            judul: 'Nilai sensor kekeruhan',
            nilai: _nilai(terbaru['nilai_adc']),
            satuan: ' ADC',
            rincian: [
              BarisRincian(
                label: 'Tegangan ADC',
                nilai: '${_nilai(terbaru['tegangan_adc'])} V',
              ),
              BarisRincian(
                label: 'Status sensor',
                nilai: _nilai(terbaru['status_sensor_keruh']),
              ),
              const Text(
                'Kategori NTU belum tersedia karena sensor belum dikalibrasi.',
                style: TextStyle(
                  color: Colors.black54,
                  fontSize: 12,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          KartuCNN(
            sampah: sampah,
            confidence: confidence,
            probabilitasBerisiko: terbaru['prob_berisiko'],
            cahaya: _nilai(terbaru['cahaya']),
            statusLampu: _nilai(terbaru['status_lampu']),
            dataBaru: _cnnDataBaru,
            formatPersentase: _persentase,
          ),
          const BagianJudul(judul: 'Riwayat aktivitas'),
          KartuRiwayatAktivitas(
            riwayat: riwayat,
            formatWaktu: _waktu,
            formatNilai: _nilai,
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: background,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: navy,
        elevation: 0,
        title: const Text(
          'Dashboard RAIDAS',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        actions: [
          IconButton(
            onPressed: _refreshDashboard,
            icon: const Icon(Icons.refresh),
            tooltip: 'Muat ulang',
          ),
        ],
      ),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _dashboardFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(),
            );
          }

          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.error_outline,
                      color: Colors.red,
                      size: 48,
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Gagal mengambil data Dashboard',
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      '${snapshot.error}',
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton.icon(
                      onPressed: _refreshDashboard,
                      icon: const Icon(Icons.refresh),
                      label: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            );
          }

          return _tampilanDashboard(snapshot.data ?? {});
        },
      ),
    );
  }
}
