import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../services/dashboard_service.dart';
import '../services/camera_capture_service.dart';
import '../widgets/navigation/raidas_drawer_key.dart';

class VisualTerkiniPage extends StatefulWidget {
  const VisualTerkiniPage({super.key});

  @override
  State<VisualTerkiniPage> createState() => _VisualTerkiniPageState();
}

class _VisualTerkiniPageState extends State<VisualTerkiniPage> {
  final DashboardService _dashboardService = DashboardService();
  final CameraCaptureService _cameraCaptureService = CameraCaptureService();

  late Future<Map<String, dynamic>> _futureData;

  bool _sedangMemintaGambar = false;
  bool _menungguHasilCNN = false;
  bool _pollingBerjalan = false;

  Timer? _timerPollingCNN;

  String? _tokenCNNsebelumPermintaan;
  int _jumlahPolling = 0;

  static const int _maksimalPolling = 36;

  static const Color _warnaAppBar = Color(0xFF00007A);
  static const Color _warnaTombol = Color(0xFF00007A);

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

  String? _tokenHasilCNN(Map<String, dynamic> data) {
    final terbaru = data['terbaru'];

    if (terbaru is! Map) return null;

    final hasil = Map<String, dynamic>.from(terbaru);

    final token = hasil['waktu_prediksi'] ??
        hasil['at'] ??
        hasil['id_prediksi'] ??
        hasil['id'];

    return token?.toString();
  }

  void _mulaiPollingHasilCNN() {
    _timerPollingCNN?.cancel();

    _jumlahPolling = 0;
    _pollingBerjalan = false;

    _timerPollingCNN = Timer.periodic(
      const Duration(seconds: 5),
      (_) => _periksaHasilCNN(),
    );
  }

  Future<void> _periksaHasilCNN() async {
    if (_pollingBerjalan || !_menungguHasilCNN || !mounted) {
      return;
    }

    _pollingBerjalan = true;
    _jumlahPolling++;

    try {
      final data = await _dashboardService.getDashboard();
      final tokenTerbaru = _tokenHasilCNN(data);

      if (tokenTerbaru != null && tokenTerbaru != _tokenCNNsebelumPermintaan) {
        _timerPollingCNN?.cancel();

        if (!mounted) return;

        setState(() {
          _futureData = Future<Map<String, dynamic>>.value(data);
          _menungguHasilCNN = false;
        });

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Gambar baru dan hasil CNN sudah tersedia.',
            ),
            behavior: SnackBarBehavior.floating,
          ),
        );

        return;
      }

      if (_jumlahPolling >= _maksimalPolling) {
        _timerPollingCNN?.cancel();

        if (!mounted) return;

        setState(() {
          _menungguHasilCNN = false;
        });

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Belum ada hasil CNN baru. Silakan muat ulang nanti.',
            ),
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (_) {
      // Polling berikutnya mencoba kembali.
    } finally {
      _pollingBerjalan = false;
    }
  }

  @override
  void dispose() {
    _timerPollingCNN?.cancel();
    super.dispose();
  }

  Future<void> _ambilGambar() async {
    if (_sedangMemintaGambar) return;

    setState(() {
      _sedangMemintaGambar = true;
    });

    try {
      // Simpan token hasil CNN sebelumnya sebagai pembanding.
      try {
        final dataSebelum = await _dashboardService.getDashboard();

        _tokenCNNsebelumPermintaan = _tokenHasilCNN(dataSebelum);
      } catch (_) {
        _tokenCNNsebelumPermintaan = null;
      }

      final requestId = await _cameraCaptureService.requestCapture();

      if (!mounted) return;

      setState(() {
        _menungguHasilCNN = true;
      });

      _mulaiPollingHasilCNN();

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Permintaan gambar dikirim (ID: $requestId). '
            'Menunggu hasil CNN...',
          ),
          behavior: SnackBarBehavior.floating,
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            e.toString().replaceFirst('Exception: ', ''),
          ),
          behavior: SnackBarBehavior.floating,
          backgroundColor: Theme.of(context).colorScheme.error,
        ),
      );
    } finally {
      if (mounted) {
        setState(() {
          _sedangMemintaGambar = false;
        });
      }
    }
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

  Widget _kartuInformasi(
    BuildContext context, {
    required String judul,
    required String nilai,
    required IconData ikon,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: colors.outlineVariant,
        ),
        boxShadow: [
          BoxShadow(
            color: colors.shadow.withValues(alpha: 0.035),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: colors.primary.withValues(alpha: 0.09),
              borderRadius: BorderRadius.circular(11),
            ),
            child: Icon(
              ikon,
              color: colors.primary,
              size: 21,
            ),
          ),
          const SizedBox(height: 12),
          Text(
            judul,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: colors.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            nilai,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: colors.onSurface,
              height: 1.35,
            ),
          ),
        ],
      ),
    );
  }

  Widget _gambar(BuildContext context, String? url) {
    final colors = Theme.of(context).colorScheme;

    if (url == null || url.isEmpty) {
      return _placeholderGambar(
        context,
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
            color: colors.surface,
            child: CircularProgressIndicator(
              color: colors.primary,
            ),
          );
        },
        errorBuilder: (context, error, stackTrace) {
          return _placeholderGambar(
            context,
            'Gambar tidak dapat dimuat',
          );
        },
      ),
    );
  }

  Widget _placeholderGambar(
    BuildContext context,
    String pesan,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      width: double.infinity,
      height: 230,
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: colors.outlineVariant,
        ),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            width: 76,
            height: 76,
            decoration: BoxDecoration(
              color: colors.primary.withValues(alpha: 0.08),
              shape: BoxShape.circle,
            ),
            child: Icon(
              Icons.camera_alt_outlined,
              size: 38,
              color: colors.primary,
            ),
          ),
          const SizedBox(height: 14),
          Text(
            pesan,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: colors.onSurfaceVariant,
            ),
          ),
        ],
      ),
    );
  }

  Widget _tampilkanData(
    BuildContext context,
    Map<String, dynamic> data,
  ) {
    final colors = Theme.of(context).colorScheme;
    final terbaru = data['terbaru'];

    if (terbaru == null || terbaru is! Map) {
      return Padding(
        padding: const EdgeInsets.all(24),
        child: Center(
          child: Text(
            'Belum ada hasil analisis CNN.',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: colors.onSurfaceVariant,
            ),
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
          Text(
            'Pemantauan Kamera',
            style: TextStyle(
              fontSize: 19,
              fontWeight: FontWeight.w800,
              color: colors.onSurface,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            'Gambar terbaru dan hasil analisis CNN RAIDAS.',
            style: TextStyle(
              fontSize: 13,
              color: colors.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 18),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: colors.surface,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(
                color: colors.outlineVariant,
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Icon(
                      Icons.camera_alt_outlined,
                      color: colors.primary,
                      size: 20,
                    ),
                    const SizedBox(width: 8),
                    Text(
                      'Gambar Kamera',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: colors.onSurface,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                _gambar(context, gambar),
              ],
            ),
          ),
          const SizedBox(height: 20),
          Text(
            'Hasil Analisis CNN',
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.w800,
              color: colors.onSurface,
            ),
          ),
          const SizedBox(height: 12),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 11,
            mainAxisSpacing: 11,
            childAspectRatio: 1.45,
            children: [
              _kartuInformasi(
                context,
                judul: 'Kelas Klasifikasi',
                nilai: kelas.toUpperCase(),
                ikon: Icons.category_outlined,
              ),
              _kartuInformasi(
                context,
                judul: 'Probabilitas Berisiko',
                nilai: probabilitas,
                ikon: Icons.warning_amber_rounded,
              ),
              _kartuInformasi(
                context,
                judul: 'Confidence CNN',
                nilai: confidence,
                ikon: Icons.verified_outlined,
              ),
              _kartuInformasi(
                context,
                judul: 'Waktu Prediksi',
                nilai: waktu,
                ikon: Icons.access_time_rounded,
              ),
            ],
          ),
          const SizedBox(height: 11),
          _kartuInformasi(
            context,
            judul: 'Sumber Kamera',
            nilai: sumberKamera,
            ikon: Icons.camera_alt_outlined,
          ),
          const SizedBox(height: 11),
          _kartuInformasi(
            context,
            judul: 'Catatan Kondisi',
            nilai: catatanKondisi,
            ikon: Icons.info_outline_rounded,
          ),
        ],
      ),
    );
  }

  Widget _tampilanGagal(
    BuildContext context,
    String pesan,
  ) {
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
              'Gagal mengambil hasil CNN.',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontWeight: FontWeight.w800,
                color: colors.onSurface,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              pesan,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 12,
                color: colors.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 18),
            ElevatedButton.icon(
              onPressed: _muatUlang,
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
      appBar: AppBar(
        backgroundColor: _warnaAppBar,
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        systemOverlayStyle: const SystemUiOverlayStyle(
          statusBarColor: _warnaAppBar,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        leading: IconButton(
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
          icon: const Icon(
            Icons.menu_rounded,
            color: Colors.white,
          ),
          tooltip: 'Buka menu',
        ),
        title: const Text(
          'Kamera',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: Colors.white,
          ),
        ),
        actions: [
          IconButton(
            onPressed: _muatUlang,
            tooltip: 'Muat ulang',
            icon: const Icon(
              Icons.refresh_rounded,
              color: Colors.white,
            ),
          ),
          const SizedBox(width: 6),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: SizedBox(
              width: double.infinity,
              height: 48,
              child: FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: _warnaTombol,
                  foregroundColor: Colors.white,
                  disabledBackgroundColor: _warnaTombol.withValues(alpha: 0.65),
                  disabledForegroundColor: Colors.white,
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  textStyle: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                onPressed: _sedangMemintaGambar ? null : _ambilGambar,
                icon: _sedangMemintaGambar
                    ? const SizedBox(
                        width: 19,
                        height: 19,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.camera_alt_rounded),
                label: Text(
                  _sedangMemintaGambar
                      ? 'Mengirim Permintaan...'
                      : 'Ambil Gambar',
                ),
              ),
            ),
          ),
          if (_menungguHasilCNN)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: Row(
                children: [
                  const SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Permintaan diterima. Menunggu kamera dan '
                      'klasifikasi CNN (maksimal 3 menit)...',
                      style: TextStyle(
                        fontSize: 12,
                        color: colors.onSurfaceVariant,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          Expanded(
            child: FutureBuilder<Map<String, dynamic>>(
              future: _futureData,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return Center(
                    child: CircularProgressIndicator(
                      color: colors.primary,
                    ),
                  );
                }

                if (snapshot.hasError) {
                  return _tampilanGagal(
                    context,
                    snapshot.error.toString(),
                  );
                }

                return RefreshIndicator(
                  color: colors.primary,
                  backgroundColor: colors.surface,
                  onRefresh: () async {
                    _muatUlang();
                    await _futureData;
                  },
                  child: ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.all(16),
                    children: [
                      _tampilkanData(
                        context,
                        snapshot.data ?? {},
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
