import 'dart:async';

import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';

import '../services/dashboard_service.dart';
import '../services/riwayat_service.dart';
import '../widgets/dashboard/bagian_judul.dart';
import '../widgets/dashboard/bagian_pembaruan_dashboard.dart';
import '../widgets/dashboard/kartu_status_saluran.dart';
import '../widgets/dashboard/kartu_riwayat_aktivitas.dart';
import '../widgets/dashboard/kartu_cnn.dart';
import '../widgets/dashboard/kartu_pemantauan_sensor.dart';
import '../widgets/dashboard/kartu_cahaya.dart';
import '../widgets/dashboard/grafik_pemantauan.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  late Future<Map<String, dynamic>> _dashboardFuture;

  late final Stream<DatabaseEvent> _sensorStream;
  late final Stream<DatabaseEvent> _intervalStream;
  late final Stream<DatabaseEvent> _captureStream;

  Timer? _timer;
  DateTime _sekarang = DateTime.now();

  String? _cnnTimestampTerakhir;
  bool _cnnDataBaru = false;
  bool _cnnSudahDiterima = false;

  bool _isRefreshing = false;

  @override
  void initState() {
    super.initState();

    _sensorStream =
        FirebaseDatabase.instance.ref('RAIDAS').onValue.asBroadcastStream();

    _intervalStream = FirebaseDatabase.instance
        .ref('devices/raidas-01/settings/interval_minutes')
        .onValue
        .asBroadcastStream();

    _captureStream = FirebaseDatabase.instance
        .ref('devices/raidas-01/commands/capture/requested_at')
        .onValue
        .asBroadcastStream();

    _muatDashboard();

    _timer = Timer.periodic(
      const Duration(seconds: 1),
      (_) {
        if (!mounted) return;

        setState(() {
          _sekarang = DateTime.now();
        });
      },
    );
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  // Mengambil data Dashboard dan Riwayat Pemantauan.
  Future<Map<String, dynamic>> _ambilDataDashboard() async {
    final data = await DashboardService().getDashboard();

    // DIAGNOSTIK DATA GRAFIK
    final grafik = data['grafik_24_jam'];

    debugPrint('========== DIAGNOSTIK GRAFIK ==========');
    debugPrint('KEY DASHBOARD: ${data.keys.toList()}');
    debugPrint('TIPE GRAFIK: ${grafik.runtimeType}');

    if (grafik is List) {
      debugPrint('JUMLAH DATA GRAFIK: ${grafik.length}');
      debugPrint(
        'CONTOH DATA GRAFIK: ${grafik.take(3).toList()}',
      );
    } else {
      debugPrint('DATA GRAFIK TIDAK BERUPA LIST');
    }

    debugPrint('=======================================');

    // Periksa perubahan data CNN.
    _periksaPerubahanCNN(data);

    try {
      // Gunakan sumber data yang sama dengan halaman Riwayat Pemantauan.
      final hasilRiwayat = await RiwayatService().getRiwayat(
        page: 1,
      );

      final rawRiwayat = hasilRiwayat['data'];
      final rawPagination = hasilRiwayat['pagination'];

      // Ambil jumlah seluruh riwayat, bukan hanya halaman pertama.
      if (rawPagination is Map) {
        data['riwayat_total'] =
            int.tryParse(rawPagination['total']?.toString() ?? '') ?? 0;
      } else {
        data['riwayat_total'] = 0;
      }

      if (rawRiwayat is List) {
        data['riwayat'] = rawRiwayat.map((item) {
          final baris = item is Map
              ? Map<String, dynamic>.from(item)
              : <String, dynamic>{};

          // Samakan pemetaan status dengan halaman Riwayat Pemantauan.
          final status = baris['status_air'] ??
              baris['status_sensor_air'] ??
              baris['level_air'] ??
              baris['level_sampah'] ??
              baris['deteksi'] ??
              'Data pemantauan';

          // Samakan pemetaan waktu dengan halaman Riwayat Pemantauan.
          final waktu = baris['at'] ?? baris['diterima'];

          return <String, dynamic>{
            ...baris,
            'status': status,
            'waktu_prediksi': waktu,
          };
        }).toList();
      } else {
        data['riwayat'] = <dynamic>[];
      }
    } catch (e) {
      debugPrint('GAGAL MEMUAT RIWAYAT DASHBOARD: $e');

      // Kegagalan riwayat tidak mengganggu data Dashboard lainnya.
      data['riwayat'] = <dynamic>[];
      data['riwayat_total'] = 0;
    }

    return data;
  }

  void _muatDashboard() {
    _dashboardFuture = _ambilDataDashboard();
  }

  String? _ambilIdentitasCNN(Map<String, dynamic> data) {
    final rawTerbaru = data['terbaru'];

    if (rawTerbaru is! Map) return null;

    final terbaru = Map<String, dynamic>.from(rawTerbaru);
    final waktu = terbaru['waktu_prediksi'] ?? terbaru['at'];

    return waktu?.toString();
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
      final futureBaru = _ambilDataDashboard();

      setState(() {
        _dashboardFuture = futureBaru;
      });

      await futureBaru;
    } catch (_) {
      // Error Dashboard ditampilkan oleh FutureBuilder.
    } finally {
      _isRefreshing = false;
    }
  }

  double _hitungProgress(
    dynamic intervalValue,
    dynamic requestedAtValue,
  ) {
    final intervalMenit = intervalValue is num
        ? intervalValue.toInt()
        : int.tryParse(intervalValue?.toString() ?? '');

    var requestedAt = requestedAtValue is num
        ? requestedAtValue.toInt()
        : int.tryParse(requestedAtValue?.toString() ?? '');

    if (intervalMenit == null ||
        intervalMenit <= 0 ||
        requestedAt == null ||
        requestedAt <= 0) {
      return 0;
    }

    // Mendukung timestamp Unix dalam detik maupun milidetik.
    if (requestedAt > 1000000000000) {
      requestedAt = requestedAt ~/ 1000;
    }

    final intervalMs = intervalMenit * 60 * 1000;
    final waktuMulaiMs = requestedAt * 1000;
    final sekarangMs = _sekarang.millisecondsSinceEpoch;

    final selisihMs = sekarangMs - waktuMulaiMs;

    if (selisihMs < 0) {
      return 0;
    }

    final waktuDalamSiklus = selisihMs % intervalMs;

    return waktuDalamSiklus / intervalMs;
  }

  String _jamBerjalan() {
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

    return '${_sekarang.day} ${bulan[_sekarang.month - 1]} '
        '${_sekarang.year}, '
        '${_sekarang.hour.toString().padLeft(2, '0')}.'
        '${_sekarang.minute.toString().padLeft(2, '0')}.'
        '${_sekarang.second.toString().padLeft(2, '0')}';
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

  String _waktu(dynamic value) {
    if (value == null) return 'Belum ada data';

    DateTime? tanggal;

    if (value is num) {
      var timestamp = value.toInt();

      // Mendukung Unix timestamp detik dan milidetik.
      if (timestamp.abs() < 1000000000000) {
        timestamp *= 1000;
      }

      tanggal = DateTime.fromMillisecondsSinceEpoch(timestamp);
    } else {
      tanggal = DateTime.tryParse(value.toString());
    }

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

  String _statusSaluran(dynamic statusAir) {
    switch (statusAir?.toString().toUpperCase()) {
      case 'RENDAH':
      case 'AMAN':
        return 'AMAN';
      case 'SEDANG':
      case 'SIAGA':
        return 'SIAGA';
      case 'TINGGI':
      case 'BAHAYA':
        return 'BAHAYA';
      default:
        return 'DATA TIDAK VALID';
    }
  }

  String _formatAngka(
    dynamic value, {
    int desimal = 1,
  }) {
    final angka = double.tryParse(value?.toString() ?? '');

    if (angka == null) return _nilai(value);

    return angka.toStringAsFixed(desimal).replaceAll('.', ',');
  }

  Widget _tampilanDashboard(
    BuildContext context,
    Map<String, dynamic> data,
    Map<dynamic, dynamic> sensor,
    double progress,
  ) {
    final colors = Theme.of(context).colorScheme;

    final rawTerbaru = data['terbaru'];

    final terbaru = rawTerbaru is Map
        ? Map<String, dynamic>.from(rawTerbaru)
        : <String, dynamic>{};

    final riwayat =
        data['riwayat'] is List ? data['riwayat'] as List : <dynamic>[];

    final totalRiwayat = int.tryParse(
          data['riwayat_total']?.toString() ?? '',
        ) ??
        riwayat.length;

    // Data grafik historis dari API Dashboard website.
    final grafikRaw = data['grafik_24_jam'];
    final dataGrafik = grafikRaw is List ? grafikRaw : <dynamic>[];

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

    final tinggi = sensor['ketinggian_air'];
    final keruh = sensor['kekeruhan_air'];
    final cahaya = sensor['pencahayaan'];

    final tinggiMap = tinggi is Map ? tinggi : <dynamic, dynamic>{};
    final keruhMap = keruh is Map ? keruh : <dynamic, dynamic>{};
    final cahayaMap = cahaya is Map ? cahaya : <dynamic, dynamic>{};

    final statusAir = tinggiMap['status_air'];
    final statusSensorAir = tinggiMap['status_sensor'];
    final statusSensorKeruh = keruhMap['status_sensor'];

    final nilaiTinggi = tinggiMap['tinggi_air_cm'];
    final nilaiAdc = keruhMap['nilai_adc'];
    final teganganAdc = keruhMap['tegangan_adc'];

    final valid = nilaiTinggi != null &&
        nilaiAdc != null &&
        statusSensorAir?.toString().toUpperCase() == 'VALID' &&
        statusSensorKeruh?.toString().toUpperCase() == 'NORMAL';

    final status = valid ? _statusSaluran(statusAir) : 'DATA TIDAK VALID';

    return RefreshIndicator(
      color: colors.primary,
      backgroundColor: colors.surface,
      onRefresh: _refreshDashboard,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          KartuStatusSaluran(status: status),
          BagianPembaruanDashboard(
            waktu: _jamBerjalan(),
            adaData: sensor.isNotEmpty,
            progress: progress,
          ),
          const BagianJudul(judul: 'Pemantauan sensor'),
          KartuPemantauanSensor(
            ketinggianAir: _formatAngka(nilaiTinggi),
            statusSensorAir: _nilai(statusSensorAir),
            kategoriAir: _nilai(statusAir),
            nilaiKekeruhan: _formatAngka(
              nilaiAdc,
              desimal: 0,
            ),
            teganganAdc: _formatAngka(
              teganganAdc,
              desimal: 3,
            ),
            statusSensorKekeruhan: _nilai(
              keruhMap['status_kekeruhan'],
            ),
          ),
          const SizedBox(height: 12),
          KartuCahaya(
            intensitas: _formatAngka(
              cahayaMap['intensitas_cahaya'],
              desimal: 2,
            ),
            statusCahaya: _nilai(
              cahayaMap['status_cahaya'],
            ),
            statusLampu: _nilai(
              cahayaMap['status_lampu'],
            ),
          ),
          const SizedBox(height: 12),
          const BagianJudul(judul: 'Grafik pemantauan'),
          GrafikPemantauan(
            data: dataGrafik,
          ),
          const SizedBox(height: 12),
          KartuCNN(
            sampah: sampah,
            confidence: confidence,
            probabilitasBerisiko: terbaru['prob_berisiko'],
            cahaya: _nilai(cahayaMap['intensitas_cahaya']),
            statusLampu: _nilai(cahayaMap['status_lampu']),
            dataBaru: _cnnDataBaru,
            formatPersentase: _persentase,
          ),
          const BagianJudul(judul: 'Riwayat aktivitas'),
          KartuRiwayatAktivitas(
            riwayat: riwayat,
            formatWaktu: _waktu,
            formatNilai: _nilai,
            totalData: totalRiwayat,
          ),
          const SizedBox(height: 20),
        ],
      ),
    );
  }

  Widget _tampilanMemuat(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Center(
      child: CircularProgressIndicator(
        color: colors.primary,
      ),
    );
  }

  Widget _tampilanError(BuildContext context, Object error) {
    final colors = Theme.of(context).colorScheme;

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 76,
              height: 76,
              decoration: BoxDecoration(
                color: colors.primary.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.cloud_off_outlined,
                size: 38,
                color: colors.primary,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              'Gagal mengambil data Dashboard',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontWeight: FontWeight.w800,
                color: colors.onSurface,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              error.toString(),
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 12,
                color: colors.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              onPressed: _refreshDashboard,
              style: ElevatedButton.styleFrom(
                backgroundColor: colors.primary,
                foregroundColor: colors.onPrimary,
                padding: const EdgeInsets.symmetric(
                  horizontal: 20,
                  vertical: 12,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              icon: const Icon(Icons.refresh_rounded),
              label: const Text('Coba Lagi'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
      backgroundColor: colors.surface,
      appBar: AppBar(
        backgroundColor: colors.surface,
        foregroundColor: colors.onSurface,
        elevation: 0,
        title: Text(
          'Dashboard RAIDAS',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: colors.onSurface,
          ),
        ),
        actions: [
          IconButton(
            onPressed: _refreshDashboard,
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh_rounded),
          ),
          const SizedBox(width: 6),
        ],
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: _sensorStream,
        builder: (context, sensorSnapshot) {
          if (sensorSnapshot.connectionState == ConnectionState.waiting) {
            return _tampilanMemuat(context);
          }

          if (sensorSnapshot.hasError) {
            return _tampilanError(context, sensorSnapshot.error!);
          }

          final rawSensor = sensorSnapshot.data?.snapshot.value;

          if (rawSensor is! Map) {
            return _tampilanError(
              context,
              Exception('Data sensor Firebase tidak tersedia.'),
            );
          }

          final sensor = Map<dynamic, dynamic>.from(rawSensor);

          // Stream interval tetap terpasang saat Dashboard di-refresh.
          return StreamBuilder<DatabaseEvent>(
            stream: _intervalStream,
            builder: (context, intervalSnapshot) {
              return StreamBuilder<DatabaseEvent>(
                stream: _captureStream,
                builder: (context, captureSnapshot) {
                  final intervalValue = intervalSnapshot.data?.snapshot.value;

                  final requestedAtValue = captureSnapshot.data?.snapshot.value;

                  final progress = _hitungProgress(
                    intervalValue,
                    requestedAtValue,
                  );

                  if (intervalSnapshot.hasError) {
                    debugPrint(
                      'ERROR INTERVAL: ${intervalSnapshot.error}',
                    );
                  }

                  if (captureSnapshot.hasError) {
                    debugPrint(
                      'ERROR REQUESTED_AT: ${captureSnapshot.error}',
                    );
                  }

                  debugPrint(
                    'INTERVAL: $intervalValue | '
                    'STATE: ${intervalSnapshot.connectionState}',
                  );

                  debugPrint(
                    'REQUESTED_AT: $requestedAtValue | '
                    'STATE: ${captureSnapshot.connectionState}',
                  );

                  debugPrint(
                    'PROGRESS: '
                    '${(progress * 100).toStringAsFixed(2)}%',
                  );

                  // FutureBuilder tetap berada di dalam StreamBuilder.
                  // Refresh Dashboard tidak melepas stream Firebase.
                  return FutureBuilder<Map<String, dynamic>>(
                    future: _dashboardFuture,
                    builder: (context, dashboardSnapshot) {
                      if (dashboardSnapshot.connectionState ==
                          ConnectionState.waiting) {
                        return _tampilanMemuat(context);
                      }

                      if (dashboardSnapshot.hasError) {
                        return _tampilanError(
                          context,
                          dashboardSnapshot.error!,
                        );
                      }

                      return _tampilanDashboard(
                        context,
                        dashboardSnapshot.data ?? {},
                        sensor,
                        progress,
                      );
                    },
                  );
                },
              );
            },
          );
        },
      ),
    );
  }
}
