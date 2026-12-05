import 'package:flutter/material.dart';
import '../services/dashboard_service.dart';

class VisualTerkiniPage extends StatefulWidget {
  const VisualTerkiniPage({super.key});

  @override
  State<VisualTerkiniPage> createState() => _VisualTerkiniPageState();
}

class _VisualTerkiniPageState extends State<VisualTerkiniPage> {
  static const Color navy = Color(0xFF00007A);
  static const Color blue = Color(0xFF0000CC);
  static const Color background = Color(0xFFEEF0FA);
  static const Color muted = Color(0xFF5B6192);
  static const Color border = Color(0xFFD5D9EA);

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

  String _buatCatatanKondisi(String status, String kelas) {
    final kondisi = '$status $kelas'.toLowerCase();

    if (kondisi.contains('penuh') || kondisi.contains('db')) {
      return 'Penumpukan sampah terdeteksi pada tingkat tinggi. '
          'Saluran berpotensi tersumbat dan perlu segera dibersihkan.';
    }

    if (kondisi.contains('kotor') ||
        kondisi.contains('berisiko') ||
        kondisi.contains('wb')) {
      return 'Terdapat sampah di area saluran. Pantau perkembangan '
          'penumpukan agar tidak menghambat aliran air.';
    }

    if (kondisi.contains('bersih') ||
        kondisi.contains('sf') ||
        kondisi.contains('aman')) {
      return 'Kondisi visual saluran terpantau aman tanpa penumpukan '
          'sampah yang terindikasi berisiko.';
    }

    return 'Menunggu hasil klasifikasi model CNN dari gambar terbaru saluran.';
  }

  Widget _informasi(
    String judul,
    String nilai,
    IconData ikon,
  ) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: border.withValues(alpha: 0.65),
        ),
      ),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: navy.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              ikon,
              color: navy,
              size: 21,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  judul,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: muted,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  nilai,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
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
      return _placeholderGambar('Belum ada gambar CNN');
    }

    return ClipRRect(
      borderRadius: BorderRadius.circular(18),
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
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: border),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            width: 76,
            height: 76,
            decoration: BoxDecoration(
              color: navy.withValues(alpha: 0.07),
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.camera_alt_outlined,
              size: 38,
              color: navy,
            ),
          ),
          const SizedBox(height: 14),
          Text(
            pesan,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: muted,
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
            style: TextStyle(color: muted),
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

    final sumberKamera = hasil['sumber']?.toString() ??
        hasil['device_id']?.toString() ??
        'Kamera Saluran';

    final statusKondisi = hasil['status']?.toString() ?? '';

    final catatanKondisi = _buatCatatanKondisi(
      statusKondisi,
      kelas,
    );

    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: const Duration(milliseconds: 500),
      curve: Curves.easeOutCubic,
      builder: (context, value, child) {
        return Opacity(
          opacity: value,
          child: Transform.translate(
            offset: Offset(0, 18 * (1 - value)),
            child: child,
          ),
        );
      },
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Pemantauan Kamera',
            style: TextStyle(
              fontSize: 19,
              fontWeight: FontWeight.w800,
              color: navy,
            ),
          ),
          const SizedBox(height: 6),
          const Text(
            'Gambar terbaru dan hasil analisis CNN RAIDAS.',
            style: TextStyle(
              fontSize: 13,
              color: muted,
            ),
          ),
          const SizedBox(height: 18),
          _gambar(gambar),
          const SizedBox(height: 20),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: border),
              boxShadow: [
                BoxShadow(
                  color: navy.withValues(alpha: 0.05),
                  blurRadius: 18,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: blue.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(
                        Icons.analytics_outlined,
                        color: blue,
                        size: 22,
                      ),
                    ),
                    const SizedBox(width: 12),
                    const Expanded(
                      child: Text(
                        'Hasil Analisis CNN',
                        style: TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                          color: navy,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                _informasi(
                  'Kelas Klasifikasi',
                  kelas.toUpperCase(),
                  Icons.category_outlined,
                ),
                const SizedBox(height: 11),
                _informasi(
                  'Probabilitas Berisiko',
                  probabilitas,
                  Icons.warning_amber_rounded,
                ),
                const SizedBox(height: 11),
                _informasi(
                  'Confidence CNN',
                  confidence,
                  Icons.verified_outlined,
                ),
                const SizedBox(height: 11),
                _informasi(
                  'Waktu Prediksi',
                  waktu,
                  Icons.access_time_rounded,
                ),
                const SizedBox(height: 11),
                _informasi(
                  'Sumber Kamera',
                  sumberKamera,
                  Icons.camera_alt_outlined,
                ),
                const SizedBox(height: 11),
                _informasi(
                  'Catatan Kondisi',
                  catatanKondisi,
                  Icons.info_outline_rounded,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _tampilanGagal(String pesan) {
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
                color: navy.withValues(alpha: 0.07),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.cloud_off_outlined,
                size: 38,
                color: navy,
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'Gagal mengambil hasil CNN.',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontWeight: FontWeight.w800,
                color: navy,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              pesan,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 12,
                color: muted,
              ),
            ),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              onPressed: _muatUlang,
              style: ElevatedButton.styleFrom(
                backgroundColor: navy,
                foregroundColor: Colors.white,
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
    return Scaffold(
      backgroundColor: background,
      appBar: AppBar(
        backgroundColor: navy,
        foregroundColor: Colors.white,
        elevation: 0,
        title: const Text(
          'Kamera',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
        actions: [
          IconButton(
            onPressed: _muatUlang,
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh_rounded),
          ),
          const SizedBox(width: 6),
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
            return _tampilanGagal(
              snapshot.error.toString(),
            );
          }

          return RefreshIndicator(
            color: navy,
            onRefresh: () async {
              _muatUlang();
              await _futureData;
            },
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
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
