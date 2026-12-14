import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:firebase_database/firebase_database.dart';

import '../services/led_control_service.dart';
import '../services/user_role_service.dart';
import '../widgets/navigation/raidas_drawer_key.dart';

class CahayaPage extends StatefulWidget {
  final RaidasUserRole role;

  const CahayaPage({
    super.key,
    required this.role,
  });

  @override
  State<CahayaPage> createState() => _CahayaPageState();
}

class _CahayaPageState extends State<CahayaPage> {
  final LedControlService _ledService = LedControlService();

  final DatabaseReference _refPencahayaan =
      FirebaseDatabase.instance.ref('RAIDAS/pencahayaan');

  final DatabaseReference _refKontrol =
      FirebaseDatabase.instance.ref('RAIDAS/kontrol');

  bool _sedangMengaturLed = false;

  bool get _isAdmin => widget.role == RaidasUserRole.admin;

  Future<void> _muatUlang() async {
    await Future.wait([
      _refPencahayaan.get(),
      _refKontrol.get(),
    ]);
  }

  Color _warnaKondisi(String status) {
    switch (status.toUpperCase()) {
      case 'TERANG':
        return const Color(0xFF20A477);
      case 'GELAP':
        return const Color(0xFFE6A23C);
      default:
        return Colors.grey;
    }
  }

  Color _warnaLampu(String status) {
    switch (status.toUpperCase()) {
      case 'MENYALA':
      case 'ON':
        return const Color(0xFF20A477);
      case 'MATI':
      case 'OFF':
        return const Color(0xFFE6A23C);
      default:
        return Colors.grey;
    }
  }

  Future<void> _aturOtomatis() async {
    if (!_isAdmin) return;

    await _kirimPerintah(
      aksi: _ledService.setModeAutomatic,
      pesan: 'Mode LED otomatis berhasil dikirim.',
    );
  }

  Future<void> _aturManual() async {
    if (!_isAdmin) return;

    await _kirimPerintah(
      aksi: _ledService.setModeManual,
      pesan: 'Mode LED manual berhasil dikirim.',
    );
  }

  Future<void> _aturStatusLed(bool nyala) async {
    if (!_isAdmin) return;

    await _kirimPerintah(
      aksi: () => _ledService.setManual(nyala),
      pesan: nyala
          ? 'Perintah menyalakan LED berhasil dikirim.'
          : 'Perintah mematikan LED berhasil dikirim.',
    );
  }

  Future<void> _kirimPerintah({
    required Future<void> Function() aksi,
    required String pesan,
  }) async {
    if (!_isAdmin || _sedangMengaturLed) return;

    setState(() => _sedangMengaturLed = true);

    try {
      await aksi();

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(pesan)),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal mengatur LED: $e')),
      );
    } finally {
      if (mounted) {
        setState(() => _sedangMengaturLed = false);
      }
    }
  }

  Widget _kartu({
    required BuildContext context,
    required String judul,
    required IconData ikon,
    required Color warna,
    required Widget isi,
  }) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: colors.outlineVariant.withValues(alpha: 0.45),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: isDark ? 0.16 : 0.035,
            ),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: warna.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  ikon,
                  color: warna,
                  size: 21,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Text(
                  judul,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          isi,
        ],
      ),
    );
  }

  Widget _kartuSensor({
    required BuildContext context,
    required String judul,
    required String nilai,
    required String satuan,
    required IconData ikon,
    required Color warna,
    required String keterangan,
  }) {
    final colors = Theme.of(context).colorScheme;

    return _kartu(
      context: context,
      judul: judul,
      ikon: ikon,
      warna: warna,
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                nilai,
                style: TextStyle(
                  color: colors.onSurface,
                  fontSize: 30,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(width: 6),
              Padding(
                padding: const EdgeInsets.only(bottom: 5),
                child: Text(
                  satuan,
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 5),
          Text(
            keterangan,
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

  Widget _kartuStatus({
    required BuildContext context,
    required String judul,
    required String status,
    required IconData ikon,
    required Color warna,
  }) {
    return _kartu(
      context: context,
      judul: judul,
      ikon: ikon,
      warna: warna,
      isi: Row(
        children: [
          Expanded(
            child: Text(
              status,
              style: TextStyle(
                color: warna,
                fontSize: 18,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(
              horizontal: 12,
              vertical: 7,
            ),
            decoration: BoxDecoration(
              color: warna.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              'STATUS',
              style: TextStyle(
                color: warna,
                fontSize: 10,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.5,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuKontrolLed({
    required BuildContext context,
    required String modeLed,
    required String perintahLed,
  }) {
    final colors = Theme.of(context).colorScheme;

    final modeNormal = modeLed.toLowerCase();
    final statusNormal = perintahLed.toUpperCase();

    final modeOtomatis = modeNormal == 'otomatis';
    final modeManual = modeNormal == 'manual';

    final ledMenyala = statusNormal == 'MENYALA' || statusNormal == 'ON';

    final statusWarna = _warnaLampu(perintahLed);

    return _kartu(
      context: context,
      judul: 'Kontrol Lampu LED',
      ikon: Icons.lightbulb_outline_rounded,
      warna: colors.primary,
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Mode Pengoperasian',
            style: TextStyle(
              color: colors.onSurfaceVariant,
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed:
                      _sedangMengaturLed || modeOtomatis ? null : _aturOtomatis,
                  icon: const Icon(
                    Icons.auto_mode_rounded,
                    size: 18,
                  ),
                  label: const Text('Otomatis'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: colors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed:
                      _sedangMengaturLed || modeManual ? null : _aturManual,
                  icon: const Icon(
                    Icons.touch_app_rounded,
                    size: 18,
                  ),
                  label: const Text('Manual'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: colors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          Row(
            children: [
              Expanded(
                child: Text(
                  'Kondisi LED',
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              Text(
                modeLed.isEmpty ? 'Tidak diketahui' : modeLed,
                style: TextStyle(
                  color: colors.primary,
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: statusWarna.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: statusWarna.withValues(alpha: 0.2),
              ),
            ),
            child: Row(
              children: [
                Icon(
                  ledMenyala
                      ? Icons.lightbulb_rounded
                      : Icons.lightbulb_outline_rounded,
                  color: statusWarna,
                  size: 30,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        perintahLed.isEmpty
                            ? 'Status tidak diketahui'
                            : perintahLed,
                        style: TextStyle(
                          color: statusWarna,
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        modeManual
                            ? 'Kontrol manual tersedia'
                            : 'LED dikendalikan secara otomatis',
                        style: TextStyle(
                          color: colors.onSurfaceVariant,
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
                if (_sedangMengaturLed)
                  const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: FilledButton.icon(
                  onPressed: _sedangMengaturLed || !modeManual || ledMenyala
                      ? null
                      : () => _aturStatusLed(true),
                  icon: const Icon(
                    Icons.power_settings_new_rounded,
                  ),
                  label: const Text('Nyalakan'),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF20A477),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: FilledButton.icon(
                  onPressed: _sedangMengaturLed || !modeManual || !ledMenyala
                      ? null
                      : () => _aturStatusLed(false),
                  icon: const Icon(
                    Icons.power_settings_new_rounded,
                  ),
                  label: const Text('Matikan'),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFFE05252),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                  ),
                ),
              ),
            ],
          ),
          if (!modeManual) ...[
            const SizedBox(height: 10),
            Text(
              'Aktifkan mode manual untuk mengendalikan LED secara langsung.',
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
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
              'Gagal memuat data cahaya',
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
            const SizedBox(height: 12),
            OutlinedButton.icon(
              onPressed: () {
                setState(() {});
              },
              icon: const Icon(Icons.refresh_rounded),
              label: const Text('Coba lagi'),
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

    final appBarColor = isDark ? colors.surface : const Color(0xFF2962DF);
    final appBarForeground = isDark ? colors.onSurface : Colors.white;

    return Scaffold(
      backgroundColor: Theme.of(context).scaffoldBackgroundColor,
      appBar: AppBar(
        backgroundColor: appBarColor,
        foregroundColor: appBarForeground,
        elevation: 0,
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
          'Pemantauan Cahaya',
          style: TextStyle(
            color: appBarForeground,
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
        actions: [
          IconButton(
            onPressed: _muatUlang,
            icon: const Icon(Icons.refresh),
            tooltip: 'Muat ulang data',
          ),
        ],
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: _refPencahayaan.onValue,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting &&
              !snapshot.hasData) {
            return _tampilanMemuat(context);
          }

          if (snapshot.hasError) {
            return _tampilanError(
              context,
              snapshot.error.toString(),
            );
          }

          final rawData = snapshot.data?.snapshot.value;

          if (rawData == null || rawData is! Map) {
            return _tampilanError(
              context,
              'Data pencahayaan belum tersedia.',
            );
          }

          final data = Map<dynamic, dynamic>.from(rawData);

          return StreamBuilder<DatabaseEvent>(
            stream: _refKontrol.onValue,
            builder: (context, kontrolSnapshot) {
              if (kontrolSnapshot.hasError) {
                return _tampilanError(
                  context,
                  kontrolSnapshot.error.toString(),
                );
              }

              final rawKontrol = kontrolSnapshot.data?.snapshot.value;

              final kontrol = rawKontrol is Map
                  ? Map<dynamic, dynamic>.from(rawKontrol)
                  : <dynamic, dynamic>{};

              final nilaiLux = data['intensitas_cahaya'] ??
                  data['lux'] ??
                  data['intensitas_lux'] ??
                  data['nilai_lux'];

              final kondisi = (data['kondisi'] ??
                      data['status_cahaya'] ??
                      'Tidak diketahui')
                  .toString();

              final statusLampu =
                  (data['status_lampu'] ?? 'Tidak diketahui').toString();

              final modeLed =
                  (kontrol['mode_led'] ?? kontrol['mode'] ?? 'Tidak diketahui')
                      .toString();

              final perintahLed =
                  (kontrol['led'] ?? 'Tidak diketahui').toString();

              final nilaiLuxText =
                  nilaiLux == null ? '--' : nilaiLux.toString();

              return RefreshIndicator(
                color: colors.primary,
                backgroundColor: colors.surface,
                onRefresh: _muatUlang,
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
                  children: [
                    Text(
                      'Pemantauan Sensor Langsung',
                      style: TextStyle(
                        color: colors.onSurface,
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 5),
                    Text(
                      'Data pencahayaan dari perangkat RAIDAS.',
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 16),
                    _kartuSensor(
                      context: context,
                      judul: 'Intensitas Cahaya',
                      nilai: nilaiLuxText,
                      satuan: 'Lux',
                      ikon: Icons.wb_sunny_outlined,
                      warna: const Color(0xFFE6A23C),
                      keterangan: 'Hasil pembacaan sensor BH1750',
                    ),
                    const SizedBox(height: 14),
                    _kartuStatus(
                      context: context,
                      judul: 'Kondisi Lingkungan',
                      status: kondisi,
                      ikon: Icons.light_mode_outlined,
                      warna: _warnaKondisi(kondisi),
                    ),
                    const SizedBox(height: 14),
                    _kartuStatus(
                      context: context,
                      judul: 'Status Lampu',
                      status: statusLampu,
                      ikon: Icons.lightbulb_outline_rounded,
                      warna: _warnaLampu(statusLampu),
                    ),

                    // Kartu kontrol hanya ditampilkan untuk Admin.
                    if (_isAdmin) ...[
                      const SizedBox(height: 16),
                      _kartuKontrolLed(
                        context: context,
                        modeLed: modeLed,
                        perintahLed: perintahLed,
                      ),
                    ],

                    const SizedBox(height: 16),
                    Container(
                      padding: const EdgeInsets.all(15),
                      decoration: BoxDecoration(
                        color: colors.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(15),
                        border: Border.all(
                          color: colors.primary.withValues(alpha: 0.12),
                        ),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(
                            Icons.info_outline_rounded,
                            color: colors.primary,
                            size: 20,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Data sensor diperbarui secara langsung melalui Firebase. '
                              'Kontrol LED mengikuti mode pengoperasian yang dipilih.',
                              style: TextStyle(
                                color: colors.onSurfaceVariant,
                                fontSize: 12,
                                height: 1.5,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}
