import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';

import '../services/led_control_service.dart';

class CahayaPage extends StatefulWidget {
  const CahayaPage({super.key});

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

  late Future<List<Map<String, dynamic>>> _riwayatFuture;

  @override
  void initState() {
    super.initState();
    _riwayatFuture = _ledService.getAktivitasLed();
  }

  Future<void> _muatUlang() async {
    setState(() {
      _riwayatFuture = _ledService.getAktivitasLed();
    });

    await Future.wait([
      _refPencahayaan.get(),
      _refKontrol.get(),
      _riwayatFuture,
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
    await _kirimPerintah(
      aksi: _ledService.setModeAutomatic,
      pesan: 'Mode LED otomatis berhasil dikirim.',
    );
  }

  Future<void> _aturManual() async {
    await _kirimPerintah(
      aksi: _ledService.setModeManual,
      pesan: 'Mode LED manual berhasil dikirim.',
    );
  }

  Future<void> _aturStatusLed(bool nyala) async {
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
    if (_sedangMengaturLed) return;

    setState(() => _sedangMengaturLed = true);

    try {
      await aksi();

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(pesan)),
      );

      setState(() {
        _riwayatFuture = _ledService.getAktivitasLed();
      });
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

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: colors.outlineVariant),
        boxShadow: [
          BoxShadow(
            color: colors.shadow.withValues(alpha: 0.04),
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
              Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: colors.surfaceContainerHighest,
                  borderRadius: BorderRadius.circular(15),
                ),
                child: Icon(ikon, color: warna, size: 27),
              ),
              const SizedBox(width: 15),
              Expanded(
                child: Text(
                  judul,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 22),
          isi,
        ],
      ),
    );
  }

  Widget _nilaiUtama({
    required BuildContext context,
    required String nilai,
    required String satuan,
    required Color warna,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.baseline,
      textBaseline: TextBaseline.alphabetic,
      children: [
        Flexible(
          child: Text(
            nilai,
            style: TextStyle(
              color: colors.onSurface,
              fontSize: 34,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(width: 8),
        Text(
          satuan,
          style: TextStyle(
            color: warna,
            fontSize: 17,
            fontWeight: FontWeight.w500,
          ),
        ),
      ],
    );
  }

  Widget _kartuIntensitas(BuildContext context, String intensitas) {
    return _kartu(
      context: context,
      judul: 'Intensitas Cahaya',
      ikon: Icons.light_mode_rounded,
      warna: const Color(0xFFE6A23C),
      isi: _nilaiUtama(
        context: context,
        nilai: intensitas,
        satuan: 'Lux',
        warna: const Color(0xFFE6A23C),
      ),
    );
  }

  Widget _kartuKondisi(BuildContext context, String status) {
    final warna = _warnaKondisi(status);

    final nilai = status.toUpperCase() == 'TERANG'
        ? 'Terang'
        : status.toUpperCase() == 'GELAP'
            ? 'Gelap'
            : status;

    return _kartu(
      context: context,
      judul: 'Kondisi Pencahayaan',
      ikon: Icons.wb_twilight_rounded,
      warna: warna,
      isi: _nilaiUtama(
        context: context,
        nilai: nilai,
        satuan: '',
        warna: warna,
      ),
    );
  }

  Widget _kartuStatusLampu(BuildContext context, String status) {
    final warna = _warnaLampu(status);

    final nilai =
        status.toUpperCase() == 'ON' || status.toUpperCase() == 'MENYALA'
            ? 'Menyala'
            : status.toUpperCase() == 'OFF' || status.toUpperCase() == 'MATI'
                ? 'Mati'
                : status;

    return _kartu(
      context: context,
      judul: 'Status Lampu LED',
      ikon: Icons.lightbulb_rounded,
      warna: warna,
      isi: _nilaiUtama(
        context: context,
        nilai: nilai,
        satuan: '',
        warna: warna,
      ),
    );
  }

  Widget _kartuKontrolLed(
    BuildContext context, {
    required String modeLed,
    required String perintahLed,
  }) {
    final colors = Theme.of(context).colorScheme;

    final mode = modeLed.toLowerCase();
    final modeOtomatis = mode == 'otomatis';
    final modeManual = mode == 'manual';
    final modeDiketahui = modeOtomatis || modeManual;

    final ledNyala = perintahLed.toUpperCase() == 'ON';

    return _kartu(
      context: context,
      judul: 'Kontrol Lampu LED',
      ikon: Icons.settings_remote_rounded,
      warna: colors.primary,
      isi: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Atur cara kerja lampu perangkat RAIDAS.',
            style: TextStyle(
              color: colors.onSurfaceVariant,
              fontSize: 13,
            ),
          ),
          const SizedBox(height: 18),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed:
                      _sedangMengaturLed || !modeDiketahui || modeOtomatis
                          ? null
                          : _aturOtomatis,
                  icon: const Icon(Icons.auto_mode_rounded),
                  label: const Text('Otomatis'),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _sedangMengaturLed || !modeDiketahui || modeManual
                      ? null
                      : _aturManual,
                  icon: const Icon(Icons.tune_rounded),
                  label: const Text('Manual'),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: colors.surfaceContainerHighest,
              borderRadius: BorderRadius.circular(15),
            ),
            child: Row(
              children: [
                Icon(
                  Icons.lightbulb_rounded,
                  color: ledNyala
                      ? const Color(0xFF20A477)
                      : colors.onSurfaceVariant,
                  size: 25,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Kontrol Manual',
                        style: TextStyle(
                          color: colors.onSurface,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        !modeDiketahui
                            ? 'Mode belum tersedia'
                            : modeOtomatis
                                ? 'Tidak aktif pada mode otomatis'
                                : ledNyala
                                    ? 'Perintah LED menyala'
                                    : 'Perintah LED mati',
                        style: TextStyle(
                          color: colors.onSurfaceVariant,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
                Switch(
                  value: ledNyala,
                  onChanged:
                      _sedangMengaturLed || !modeManual ? null : _aturStatusLed,
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Icon(
                Icons.info_outline_rounded,
                color: colors.primary,
                size: 18,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Mode aktif: ${modeOtomatis ? 'Otomatis' : modeManual ? 'Manual' : 'Tidak diketahui'}',
                  style: TextStyle(
                    color: colors.primary,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              if (_sedangMengaturLed)
                const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
            ],
          ),
        ],
      ),
    );
  }

  String _formatTanggal(dynamic value) {
    if (value == null) return 'Waktu tidak tersedia';

    DateTime? tanggal;

    if (value is int) {
      tanggal = DateTime.fromMillisecondsSinceEpoch(value);
    } else if (value is num) {
      tanggal = DateTime.fromMillisecondsSinceEpoch(value.toInt());
    } else {
      tanggal = DateTime.tryParse(value.toString());
    }

    if (tanggal == null) return value.toString();

    final lokal = tanggal.toLocal();

    final hari = lokal.day.toString().padLeft(2, '0');
    final bulan = lokal.month.toString().padLeft(2, '0');
    final tahun = lokal.year.toString();
    final jam = lokal.hour.toString().padLeft(2, '0');
    final menit = lokal.minute.toString().padLeft(2, '0');

    return '$hari/$bulan/$tahun • $jam:$menit';
  }

  Widget _itemRiwayat(
    BuildContext context,
    Map<String, dynamic> item,
  ) {
    final colors = Theme.of(context).colorScheme;

    final mode = (item['mode_led'] ?? 'Tidak diketahui').toString();
    final status = (item['status_led'] ?? '-').toString();
    final sumber = (item['sumber'] ?? '-').toString();
    final aktor = (item['aktor'] ?? '-').toString();
    final waktu = _formatTanggal(item['waktu_aktivitas']);

    final statusWarna = _warnaLampu(status);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: colors.surfaceContainerHighest.withValues(alpha: 0.55),
        borderRadius: BorderRadius.circular(15),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.history_rounded,
                color: colors.primary,
                size: 21,
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Text(
                  mode[0].toUpperCase() + mode.substring(1),
                  style: TextStyle(
                    color: colors.onSurface,
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
              ),
              if (status != '-' && status.isNotEmpty)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: statusWarna.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    status.toUpperCase(),
                    style: TextStyle(
                      color: statusWarna,
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 12),
          _barisRiwayat(
            context,
            Icons.access_time_rounded,
            waktu,
          ),
          const SizedBox(height: 7),
          _barisRiwayat(
            context,
            Icons.devices_rounded,
            'Sumber: $sumber',
          ),
          const SizedBox(height: 7),
          _barisRiwayat(
            context,
            Icons.person_outline_rounded,
            'Aktor: $aktor',
          ),
        ],
      ),
    );
  }

  Widget _barisRiwayat(
    BuildContext context,
    IconData ikon,
    String teks,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Row(
      children: [
        Icon(
          ikon,
          size: 15,
          color: colors.onSurfaceVariant,
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            teks,
            style: TextStyle(
              color: colors.onSurfaceVariant,
              fontSize: 12,
            ),
          ),
        ),
      ],
    );
  }

  Widget _kartuRiwayatLed(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return _kartu(
      context: context,
      judul: 'Riwayat Aktivitas LED',
      ikon: Icons.history_rounded,
      warna: colors.primary,
      isi: FutureBuilder<List<Map<String, dynamic>>>(
        future: _riwayatFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Padding(
              padding: EdgeInsets.symmetric(vertical: 24),
              child: Center(
                child: CircularProgressIndicator(),
              ),
            );
          }

          if (snapshot.hasError) {
            return Column(
              children: [
                Icon(
                  Icons.cloud_off_outlined,
                  color: colors.error,
                  size: 32,
                ),
                const SizedBox(height: 10),
                Text(
                  'Riwayat aktivitas gagal dimuat.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  snapshot.error.toString(),
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 11,
                  ),
                ),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: () {
                    setState(() {
                      _riwayatFuture = _ledService.getAktivitasLed();
                    });
                  },
                  icon: const Icon(Icons.refresh_rounded),
                  label: const Text('Coba lagi'),
                ),
              ],
            );
          }

          final riwayat = snapshot.data ?? [];

          if (riwayat.isEmpty) {
            return Padding(
              padding: const EdgeInsets.symmetric(vertical: 18),
              child: Center(
                child: Column(
                  children: [
                    Icon(
                      Icons.history_toggle_off_rounded,
                      color: colors.onSurfaceVariant,
                      size: 36,
                    ),
                    const SizedBox(height: 10),
                    Text(
                      'Belum ada aktivitas LED.',
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
            );
          }

          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                '${riwayat.length} aktivitas terbaru',
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                  fontSize: 12,
                ),
              ),
              const SizedBox(height: 14),
              ...riwayat.map(
                (item) => _itemRiwayat(context, item),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _tampilanMemuat(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Center(
      child: CircularProgressIndicator(color: colors.primary),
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
              ),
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
      backgroundColor: Theme.of(context).scaffoldBackgroundColor,
      appBar: AppBar(
        backgroundColor: colors.surface,
        foregroundColor: colors.onSurface,
        elevation: 0,
        title: Text(
          'Pemantauan Cahaya',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: colors.onSurface,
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

          if (rawData is! Map) {
            return _tampilanError(
              context,
              'Data pencahayaan Firebase belum tersedia.',
            );
          }

          final data = Map<dynamic, dynamic>.from(rawData);

          final intensitas = data['intensitas_cahaya'];
          final statusCahaya =
              (data['status_cahaya'] ?? 'TIDAK DIKETAHUI').toString();
          final statusLampu =
              (data['status_lampu'] ?? 'TIDAK DIKETAHUI').toString();

          final nilaiIntensitas = intensitas is num
              ? intensitas.toStringAsFixed(2).replaceAll('.', ',')
              : double.tryParse('$intensitas')
                      ?.toStringAsFixed(2)
                      .replaceAll('.', ',') ??
                  'Belum tersedia';

          return StreamBuilder<DatabaseEvent>(
            stream: _refKontrol.onValue,
            builder: (context, kontrolSnapshot) {
              final rawKontrol = kontrolSnapshot.data?.snapshot.value;

              final kontrol = rawKontrol is Map
                  ? Map<dynamic, dynamic>.from(rawKontrol)
                  : <dynamic, dynamic>{};

              final modeLed = (kontrol['mode_led'] ?? '').toString();
              final perintahLed = (kontrol['led'] ?? '').toString();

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
                    const SizedBox(height: 6),
                    Text(
                      'Informasi intensitas dan kondisi pencahayaan perangkat secara langsung.',
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 13,
                      ),
                    ),
                    const SizedBox(height: 16),
                    _kartuIntensitas(context, nilaiIntensitas),
                    const SizedBox(height: 16),
                    _kartuKondisi(context, statusCahaya),
                    const SizedBox(height: 16),
                    _kartuStatusLampu(context, statusLampu),
                    const SizedBox(height: 20),
                    Text(
                      'Pengaturan Lampu',
                      style: TextStyle(
                        color: colors.onSurface,
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 12),
                    _kartuKontrolLed(
                      context,
                      modeLed: modeLed,
                      perintahLed: perintahLed,
                    ),
                    const SizedBox(height: 16),
                    _kartuRiwayatLed(context),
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
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Status lampu menampilkan kondisi aktual dari sensor Firebase. Perintah ON/OFF ditampilkan pada panel kontrol.',
                              style: TextStyle(
                                color: colors.onSurface,
                                fontSize: 12,
                                height: 1.5,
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
