import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../services/dashboard_service.dart';
import '../services/camera_capture_service.dart';
import '../services/user_role_service.dart';
import '../widgets/navigation/raidas_drawer_key.dart';

class VisualTerkiniPage extends StatefulWidget {
  final RaidasUserRole role;

  const VisualTerkiniPage({super.key, required this.role});

  @override
  State<VisualTerkiniPage> createState() => _VisualTerkiniPageState();
}

class _VisualTerkiniPageState extends State<VisualTerkiniPage> {
  bool get _isAdmin => widget.role == RaidasUserRole.admin;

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
  static const Color _biruWebsite = Color(0xFF2962DF);
  static const Color _hijau = Color(0xFF20A477);
  static const Color _kuning = Color(0xFFE6A23C);
  static const Color _merah = Color(0xFFE05252);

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
    // Warga hanya dapat melihat gambar dan hasil CNN, bukan meminta capture.
    if (!_isAdmin || _sedangMemintaGambar) return;

    setState(() {
      _sedangMemintaGambar = true;
    });

    try {
      // Simpan token CNN sebelum permintaan gambar baru.
      try {
        final dataSebelum = await _dashboardService.getDashboard();

        _tokenCNNsebelumPermintaan = _tokenHasilCNN(dataSebelum);
      } catch (_) {
        _tokenCNNsebelumPermintaan = null;
      }

      // Kirim permintaan dan terima seluruh respons dari Laravel.
      final hasilPermintaan =
          await _cameraCaptureService.requestCaptureResult();

      final requestId = hasilPermintaan['request_id'];

      if (requestId == null) {
        throw Exception('ID permintaan gambar tidak ditemukan.');
      }

      // Periksa respons backend IoT.
      final dataBackend = hasilPermintaan['data'];

      if (dataBackend is Map &&
          dataBackend['status']?.toString() != 'success') {
        throw Exception(
          dataBackend['message']?.toString() ??
              'Backend gagal mengambil gambar atau menjalankan CNN.',
        );
      }

      if (!mounted) return;

      setState(() {
        _menungguHasilCNN = true;
      });

      // Dashboard tetap menjadi sumber data utama hasil CNN.
      _mulaiPollingHasilCNN();

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Gambar berhasil diproses (ID: $requestId). '
            'Memperbarui hasil CNN...',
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

  // Mengikuti aturan website:
  // nilai <= 1 dianggap rasio, nilai > 1 dianggap persentase.
  double? _nilaiPersen(dynamic nilai) {
    if (nilai == null) return null;

    final angka = double.tryParse(nilai.toString());

    if (angka == null) return null;

    final persen = angka.abs() <= 1 ? angka * 100 : angka;

    return persen.clamp(0.0, 100.0).toDouble();
  }

  String _formatPersen(dynamic nilai) {
    final persen = _nilaiPersen(nilai);

    if (persen == null) return '–';

    return '${persen.toStringAsFixed(1).replaceAll('.', ',')}%';
  }

  String _formatWaktu(dynamic nilai) {
    if (nilai == null) return 'Belum ada data';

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

  Color _warnaStatusCNN(String status) {
    final kondisi = status.toLowerCase();

    if (kondisi.contains('bahaya') ||
        kondisi.contains('penuh') ||
        kondisi.contains('db')) {
      return _merah;
    }

    if (kondisi.contains('siaga') ||
        kondisi.contains('kotor') ||
        kondisi.contains('berisiko') ||
        kondisi.contains('wb')) {
      return _kuning;
    }

    if (kondisi.contains('aman') ||
        kondisi.contains('bersih') ||
        kondisi.contains('sf')) {
      return _hijau;
    }

    return const Color(0xFF8292A8);
  }

  String _buatCatatanKondisi(String status) {
    final kondisi = status.toLowerCase();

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

    if (kondisi.contains('bersih') || kondisi.contains('sf')) {
      return 'Kondisi visual saluran terpantau bersih tanpa '
          'penumpukan sampah berarti.';
    }

    return 'Menunggu hasil klasifikasi model CNN dari gambar terbaru saluran.';
  }

  Widget _barisHasilCNN(
    BuildContext context,
    String judul,
    String nilai,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 13),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              judul,
              style: TextStyle(
                fontSize: 14,
                color: colors.onSurfaceVariant,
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
                fontSize: 14,
                fontWeight: FontWeight.w700,
                color: colors.onSurface,
              ),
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
      borderRadius: BorderRadius.circular(14),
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
        borderRadius: BorderRadius.circular(14),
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

  Widget _kartuGambar(
    BuildContext context,
    String? gambar,
    String waktu,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Container(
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
          const SizedBox(height: 12),
          Divider(
            height: 1,
            color: colors.outlineVariant,
          ),
          const SizedBox(height: 10),
          Text.rich(
            TextSpan(
              children: [
                TextSpan(
                  text: 'Waktu pengambilan: ',
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                TextSpan(
                  text: waktu,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuHasilCNN(
    BuildContext context, {
    required String status,
    required String tingkat,
    required double? probabilitas,
    required String confidence,
    required String sumberKamera,
    required String catatan,
  }) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;

    final warnaStatus = _warnaStatusCNN(status);
    final statusTampil =
        status.isEmpty ? 'Belum tersedia' : status.toUpperCase();

    final isDark = theme.brightness == Brightness.dark;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: colors.outlineVariant,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: isDark ? 0.14 : 0.025,
            ),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'Hasil analisis CNN',
                  style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    color: colors.onSurface,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 11,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: _biruWebsite.withValues(alpha: 0.09),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Text(
                  'Model CNN',
                  style: TextStyle(
                    color: _biruWebsite,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'Ringkasan klasifikasi kondisi penumpukan sampah '
            'dari gambar terkini.',
            style: TextStyle(
              fontSize: 12,
              height: 1.45,
              color: colors.onSurfaceVariant,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 10),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 13),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    'Status kondisi',
                    style: TextStyle(
                      fontSize: 14,
                      color: colors.onSurfaceVariant,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                Flexible(
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 11,
                      vertical: 7,
                    ),
                    decoration: BoxDecoration(
                      color: warnaStatus.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      statusTampil,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: warnaStatus,
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          Divider(
            height: 1,
            color: colors.outlineVariant,
          ),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 13),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Tingkat penumpukan',
                        style: TextStyle(
                          fontSize: 14,
                          color: colors.onSurfaceVariant,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Flexible(
                      child: Text(
                        tingkat,
                        textAlign: TextAlign.end,
                        style: TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                          color: colors.onSurface,
                        ),
                      ),
                    ),
                  ],
                ),
                if (probabilitas != null) ...[
                  const SizedBox(height: 10),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(20),
                    child: LinearProgressIndicator(
                      value: probabilitas / 100,
                      minHeight: 7,
                      backgroundColor: colors.surfaceContainerHighest,
                      color: _biruWebsite,
                    ),
                  ),
                ],
              ],
            ),
          ),
          Divider(
            height: 1,
            color: colors.outlineVariant,
          ),
          _barisHasilCNN(
            context,
            'Confidence rata-rata',
            confidence,
          ),
          Divider(
            height: 1,
            color: colors.outlineVariant,
          ),
          _barisHasilCNN(
            context,
            'Sumber kamera',
            sumberKamera,
          ),
          const SizedBox(height: 8),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(13),
            decoration: BoxDecoration(
              color: colors.surfaceContainerHighest.withValues(
                alpha: 0.45,
              ),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: colors.outlineVariant.withValues(alpha: 0.6),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'CATATAN KONDISI',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.3,
                    color: colors.onSurfaceVariant,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  catatan,
                  style: TextStyle(
                    fontSize: 12,
                    height: 1.5,
                    color: colors.onSurface,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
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
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
      );
    }

    final hasil = Map<String, dynamic>.from(terbaru);

    // Mengikuti fallback gambar pada website.
    final gambar = hasil['gambar']?.toString() ??
        hasil['foto_url']?.toString() ??
        hasil['url']?.toString();

    final kelas = hasil['kelas']?.toString() ??
        hasil['deteksi']?.toString() ??
        'Belum tersedia';

    // Website menggunakan status, lalu fallback ke kelas.
    final statusRaw = hasil['status'] ?? hasil['kelas'];

    final statusKondisi = statusRaw?.toString() ?? '';

    final probabilitasAngka = _nilaiPersen(
      hasil['prob_berisiko'],
    );

    final probabilitas = probabilitasAngka != null
        ? '${probabilitasAngka.toStringAsFixed(1).replaceAll('.', ',')}%'
        : hasil['level_sampah']?.toString() ?? 'Belum dianalisis';

    final confidence = _formatPersen(
      hasil['confidence'],
    );

    // Website memprioritaskan at, lalu waktu_prediksi.
    final waktu = _formatWaktu(
      hasil['at'] ?? hasil['waktu_prediksi'],
    );

    final sumberKamera = hasil['sumber']?.toString() ??
        hasil['device_id']?.toString() ??
        'Kamera Saluran';

    // Catatan mengikuti statusRaw website.
    final catatanKondisi = _buatCatatanKondisi(
      statusKondisi.isNotEmpty ? statusKondisi : kelas,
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
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 18),
          _kartuGambar(
            context,
            gambar,
            waktu,
          ),
          const SizedBox(height: 16),
          _kartuHasilCNN(
            context,
            status: statusKondisi,
            tingkat: probabilitas,
            probabilitas: probabilitasAngka,
            confidence: confidence,
            sumberKamera: sumberKamera,
            catatan: catatanKondisi,
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Icon(
                Icons.history_rounded,
                size: 17,
                color: colors.onSurfaceVariant,
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  'Arsip hasil deteksi tersedia pada Riwayat Pemantauan.',
                  style: TextStyle(
                    fontSize: 11,
                    color: colors.onSurfaceVariant,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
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
                fontWeight: FontWeight.w600,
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
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final appBarColor = isDark ? colors.surface : _biruWebsite;
    final appBarForeground = isDark ? colors.onSurface : Colors.white;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: appBarColor,
        foregroundColor: appBarForeground,
        elevation: 0,
        scrolledUnderElevation: 0,
        systemOverlayStyle: SystemUiOverlayStyle(
          statusBarColor: appBarColor,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        leading: IconButton(
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
          icon: const Icon(Icons.menu_rounded),
          tooltip: 'Buka menu',
        ),
        title: Text(
          'Kamera',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: appBarForeground,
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
      body: Column(
        children: [
          if (_isAdmin) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
              child: SizedBox(
                width: double.infinity,
                height: 48,
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: _biruWebsite,
                    foregroundColor: Colors.white,
                    disabledBackgroundColor:
                        _biruWebsite.withValues(alpha: 0.65),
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
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
          ],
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
