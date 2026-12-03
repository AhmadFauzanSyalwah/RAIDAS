import 'package:flutter/material.dart';
import '../services/dashboard_service.dart';

class VisualTerkiniPage extends StatefulWidget {
  const VisualTerkiniPage({super.key});

  @override
  State<VisualTerkiniPage> createState() => _VisualTerkiniPageState();
}

class _VisualTerkiniPageState extends State<VisualTerkiniPage> {
  static const Color navy = Color(0xFF142D59);
  static const Color background = Color(0xFFF3F6FC);

  final DashboardService _dashboardService = DashboardService();

  late Future<Map<String, dynamic>> _futureData;

  @override
  void initState() {
    super.initState();
    _futureData = _ambilData();
  }

  Future<Map<String, dynamic>> _ambilData() {
    return _dashboardService.getDashboard();
  }

  void _muatUlang() {
    setState(() {
      _futureData = _ambilData();
    });
  }

  String _formatPersen(dynamic nilai) {
    if (nilai == null) return 'Belum tersedia';

    final angka = double.tryParse(nilai.toString());

    if (angka == null) return 'Belum tersedia';

    return '${(angka * 100).toStringAsFixed(1)}%';
  }

  String _formatWaktu(dynamic nilai) {
    if (nilai == null) return 'Belum tersedia';

    final waktu = DateTime.tryParse(nilai.toString());

    if (waktu == null) return nilai.toString();

    final lokal = waktu.toLocal();

    final tanggal = lokal.day.toString().padLeft(2, '0');
    final bulan = lokal.month.toString().padLeft(2, '0');
    final tahun = lokal.year;
    final jam = lokal.hour.toString().padLeft(2, '0');
    final menit = lokal.minute.toString().padLeft(2, '0');

    return '$tanggal-$bulan-$tahun, $jam:$menit';
  }

  Widget _informasi(
    String judul,
    String nilai,
    IconData ikon,
  ) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFF5F7FC),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Icon(ikon, color: navy, size: 22),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  judul,
                  style: const TextStyle(
                    fontSize: 12,
                    color: Colors.blueGrey,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  nilai,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: navy,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _gambar(String? url) {
    if (url == null || url.isEmpty) {
      return _placeholderGambar(
        'Belum ada gambar CNN',
      );
    }

    return ClipRRect(
      borderRadius: BorderRadius.circular(16),
      child: Image.network(
        url,
        width: double.infinity,
        height: 230,
        fit: BoxFit.cover,
        loadingBuilder: (context, child, progress) {
          if (progress == null) return child;

          return Container(
            height: 230,
            alignment: Alignment.center,
            color: Colors.white,
            child: const CircularProgressIndicator(
              color: navy,
            ),
          );
        },
        errorBuilder: (context, error, stackTrace) {
          return _placeholderGambar(
            'Gambar tidak dapat dimuat',
          );
        },
      ),
    );
  }

  Widget _placeholderGambar(String pesan) {
    return Container(
      width: double.infinity,
      height: 230,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: const Color(0xFFDCE3EF),
        ),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(
            Icons.camera_alt_outlined,
            size: 56,
            color: Colors.blueGrey,
          ),
          const SizedBox(height: 12),
          Text(
            pesan,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: navy,
            ),
          ),
        ],
      ),
    );
  }

  Widget _tampilkanData(Map<String, dynamic> data) {
    final terbaru = data['terbaru'];

    if (terbaru == null || terbaru is! Map) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text(
            'Belum ada hasil analisis CNN.',
            textAlign: TextAlign.center,
            style: TextStyle(color: Colors.blueGrey),
          ),
        ),
      );
    }

    final hasil = Map<String, dynamic>.from(terbaru);

    final gambar = hasil['gambar']?.toString();
    final kelas = hasil['kelas']?.toString() ??
        hasil['deteksi']?.toString() ??
        'Belum tersedia';

    final probabilitas = _formatPersen(
      hasil['prob_berisiko'],
    );

    final confidence = _formatPersen(
      hasil['confidence'],
    );

    final waktu = _formatWaktu(
      hasil['waktu_prediksi'] ?? hasil['at'],
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Pemantauan Kamera',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.bold,
            color: navy,
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Gambar terbaru dan hasil analisis CNN RAIDAS.',
          style: TextStyle(
            fontSize: 13,
            color: Colors.blueGrey,
          ),
        ),
        const SizedBox(height: 16),
        _gambar(gambar),
        const SizedBox(height: 16),
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Hasil Analisis CNN',
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.bold,
                  color: navy,
                ),
              ),
              const SizedBox(height: 14),
              _informasi(
                'Kelas Klasifikasi',
                kelas.toUpperCase(),
                Icons.analytics_outlined,
              ),
              const SizedBox(height: 10),
              _informasi(
                'Probabilitas Berisiko',
                probabilitas,
                Icons.warning_amber_rounded,
              ),
              const SizedBox(height: 10),
              _informasi(
                'Confidence CNN',
                confidence,
                Icons.verified_outlined,
              ),
              const SizedBox(height: 10),
              _informasi(
                'Waktu Prediksi',
                waktu,
                Icons.access_time,
              ),
            ],
          ),
        ),
      ],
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
          'Visual Terkini',
          style: TextStyle(
            fontWeight: FontWeight.bold,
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
        future: _futureData,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(
                color: navy,
              ),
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
                      Icons.cloud_off_outlined,
                      size: 52,
                      color: Colors.blueGrey,
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Gagal mengambil hasil CNN.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        color: navy,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      snapshot.error.toString(),
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 12,
                        color: Colors.blueGrey,
                      ),
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton.icon(
                      onPressed: _muatUlang,
                      icon: const Icon(Icons.refresh),
                      label: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            );
          }

          return RefreshIndicator(
            onRefresh: () async {
              _muatUlang();
              await _futureData;
            },
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _tampilkanData(snapshot.data!),
              ],
            ),
          );
        },
      ),
    );
  }
}
