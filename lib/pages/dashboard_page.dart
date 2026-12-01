import 'package:flutter/material.dart';
import '../services/dashboard_service.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  late Future<Map<String, dynamic>> _dashboardFuture;

  static const Color navy = Color(0xFF142D59);
  static const Color blue = Color(0xFF2456A6);
  static const Color background = Color(0xFFF3F6FC);

  @override
  void initState() {
    super.initState();
    _muatDashboard();
  }

  void _muatDashboard() {
    _dashboardFuture = DashboardService().getDashboard();
  }

  Future<void> _refreshDashboard() async {
    setState(_muatDashboard);

    try {
      await _dashboardFuture;
    } catch (_) {
      // Error ditampilkan oleh FutureBuilder.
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

  Widget _kartuSensor({
    required IconData ikon,
    required String judul,
    required String nilai,
    required String satuan,
    required List<Widget> rincian,
  }) {
    return Card(
      elevation: 1,
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: const BorderSide(color: Color(0xFFE5EAF3)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(ikon, color: blue, size: 25),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    judul,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: navy,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            RichText(
              text: TextSpan(
                style: const TextStyle(
                  color: navy,
                  fontSize: 27,
                  fontWeight: FontWeight.bold,
                ),
                children: [
                  TextSpan(text: nilai),
                  TextSpan(
                    text: satuan,
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.normal,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            ...rincian,
          ],
        ),
      ),
    );
  }

  Widget _barisRincian(String label, String nilai) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                color: Colors.black54,
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: navy,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _bagianJudul(String judul) {
    return Padding(
      padding: const EdgeInsets.only(top: 18, bottom: 10),
      child: Text(
        judul,
        style: const TextStyle(
          fontSize: 18,
          fontWeight: FontWeight.bold,
          color: navy,
        ),
      ),
    );
  }

  Widget _tampilanDashboard(Map<String, dynamic> data) {
    final rawTerbaru = data['terbaru'];

    final terbaru = rawTerbaru is Map
        ? Map<String, dynamic>.from(rawTerbaru)
        : <String, dynamic>{};

    final status = _nilai(terbaru['status']);

    final waktu = terbaru['at'] ?? terbaru['waktu_prediksi'];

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
          // STATUS KONDISI SALURAN
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [
                  Color(0xFF142D59),
                  Color(0xFF2865B5),
                ],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'STATUS KONDISI SALURAN',
                  style: TextStyle(
                    color: Colors.white70,
                    fontSize: 12,
                    letterSpacing: 1,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  status,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 27,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Kondisi saluran drainase RAIDAS',
                  style: TextStyle(
                    color: Colors.white70,
                    fontSize: 14,
                  ),
                ),
              ],
            ),
          ),

          // PEMBARUAN TERAKHIR
          _bagianJudul('Pembaruan terakhir'),

          Card(
            elevation: 1,
            color: Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(18),
              side: const BorderSide(color: Color(0xFFE5EAF3)),
            ),
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Waktu pembaruan',
                    style: TextStyle(color: Colors.black54),
                  ),
                  const SizedBox(height: 5),
                  Text(
                    _waktu(waktu),
                    style: const TextStyle(
                      fontSize: 19,
                      fontWeight: FontWeight.bold,
                      color: navy,
                    ),
                  ),
                  const SizedBox(height: 15),
                  LinearProgressIndicator(
                    value: terbaru.isEmpty ? 0 : 1,
                    minHeight: 7,
                    backgroundColor: const Color(0xFFE7ECF5),
                    color: blue,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    terbaru.isEmpty
                        ? 'Menunggu data pertama dari perangkat.'
                        : 'Data pemantauan berhasil diterima dari perangkat.',
                    style: const TextStyle(
                      fontSize: 12,
                      color: Colors.black54,
                    ),
                  ),
                ],
              ),
            ),
          ),

          // KETINGGIAN AIR
          _bagianJudul('Pemantauan sensor'),

          _kartuSensor(
            ikon: Icons.water,
            judul: 'Ketinggian air',
            nilai: _nilai(terbaru['air']),
            satuan: ' cm',
            rincian: [
              _barisRincian(
                'Status sensor',
                _nilai(terbaru['status_sensor_air']),
              ),
              _barisRincian(
                'Kategori',
                _nilai(terbaru['level_air']),
              ),
            ],
          ),

          // KEKERUHAN AIR
          const SizedBox(height: 12),

          _kartuSensor(
            ikon: Icons.opacity,
            judul: 'Nilai sensor kekeruhan',
            nilai: _nilai(terbaru['nilai_adc']),
            satuan: ' ADC',
            rincian: [
              _barisRincian(
                'Tegangan ADC',
                '${_nilai(terbaru['tegangan_adc'])} V',
              ),
              _barisRincian(
                'Status sensor',
                _nilai(terbaru['status_sensor_keruh']),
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

          // SAMPAH DAN PENCAHAYAAN
          const SizedBox(height: 12),

          _kartuSensor(
            ikon: Icons.delete_outline,
            judul: 'Penumpukan sampah',
            nilai: sampah,
            satuan: '',
            rincian: [
              if (confidence != null)
                _barisRincian(
                  'Confidence CNN',
                  confidence,
                ),
              _barisRincian(
                'Probabilitas berisiko',
                terbaru['prob_berisiko'] == null
                    ? 'Belum tersedia'
                    : _persentase(terbaru['prob_berisiko']),
              ),
              _barisRincian(
                'Kondisi cahaya',
                _nilai(terbaru['cahaya']),
              ),
              _barisRincian(
                'Status lampu',
                _nilai(terbaru['status_lampu']),
              ),
            ],
          ),

          // RIWAYAT AKTIVITAS
          _bagianJudul('Riwayat aktivitas'),

          Card(
            elevation: 1,
            color: Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(18),
              side: const BorderSide(color: Color(0xFFE5EAF3)),
            ),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                children: [
                  Row(
                    children: [
                      const Expanded(
                        child: Text(
                          'Pemantauan terbaru',
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            color: navy,
                          ),
                        ),
                      ),
                      Text(
                        '${riwayat.length} data',
                        style: const TextStyle(
                          color: Colors.black54,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                  const Divider(height: 22),
                  if (riwayat.isEmpty)
                    const Padding(
                      padding: EdgeInsets.all(12),
                      child: Text(
                        'Belum ada riwayat pemantauan.',
                      ),
                    )
                  else
                    ...riwayat.take(6).map((item) {
                      final baris = item is Map
                          ? Map<String, dynamic>.from(item)
                          : <String, dynamic>{};

                      return ListTile(
                        contentPadding: EdgeInsets.zero,
                        leading: const CircleAvatar(
                          backgroundColor: Color(0xFFE8EEF9),
                          child: Icon(
                            Icons.history,
                            color: blue,
                          ),
                        ),
                        title: Text(
                          _nilai(baris['status']),
                          style: const TextStyle(
                            fontWeight: FontWeight.w600,
                            fontSize: 14,
                          ),
                        ),
                        subtitle: Text(
                          _waktu(
                            baris['at'] ?? baris['waktu_prediksi'],
                          ),
                        ),
                        dense: true,
                      );
                    }),
                ],
              ),
            ),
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
