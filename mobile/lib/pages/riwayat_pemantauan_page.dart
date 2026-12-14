import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../services/riwayat_service.dart';
import '../widgets/navigation/raidas_drawer_key.dart';

class RiwayatPemantauanPage extends StatefulWidget {
  const RiwayatPemantauanPage({super.key});

  @override
  State<RiwayatPemantauanPage> createState() => _RiwayatPemantauanPageState();
}

class _RiwayatPemantauanPageState extends State<RiwayatPemantauanPage> {
  static const Color success = Color(0xFF20A477);
  static const Color warning = Color(0xFFE6A23C);
  static const Color danger = Color(0xFFE05252);

  final RiwayatService _service = RiwayatService();
  final TextEditingController _searchController = TextEditingController();

  List<Map<String, dynamic>> _riwayat = [];

  bool _loading = true;
  String? _error;
  String _sumber = '';
  int _page = 1;
  int _lastPage = 1;
  int _total = 0;

  @override
  void initState() {
    super.initState();
    _ambilRiwayat();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _ambilRiwayat() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final hasil = await _service.getRiwayat(
        pencarian: _searchController.text,
        sumber: _sumber.isEmpty ? null : _sumber,
        page: _page,
      );

      final data = hasil['data'];
      final pagination = hasil['pagination'];

      if (!mounted) return;

      setState(() {
        _riwayat = data is List
            ? data.map((item) => Map<String, dynamic>.from(item)).toList()
            : [];

        if (pagination is Map) {
          _page = int.tryParse(
                pagination['current_page']?.toString() ?? '',
              ) ??
              1;

          _lastPage = int.tryParse(
                pagination['last_page']?.toString() ?? '',
              ) ??
              1;

          _total = int.tryParse(
                pagination['total']?.toString() ?? '',
              ) ??
              0;
        } else {
          _lastPage = 1;
          _total = _riwayat.length;
        }

        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _loading = false;
        _error = e.toString().replaceFirst('Exception: ', '');
      });
    }
  }

  void _cari() {
    _page = 1;
    _ambilRiwayat();
  }

  void _ubahSumber(String? value) {
    setState(() {
      _sumber = value ?? '';
      _page = 1;
    });

    _ambilRiwayat();
  }

  void _halamanSebelumnya() {
    if (_page <= 1) return;

    setState(() => _page--);
    _ambilRiwayat();
  }

  void _halamanBerikutnya() {
    if (_page >= _lastPage) return;

    setState(() => _page++);
    _ambilRiwayat();
  }

  String _nilai(dynamic value, {String fallback = '-'}) {
    if (value == null || value.toString().trim().isEmpty) {
      return fallback;
    }

    return value.toString();
  }

  String _titleCase(dynamic value) {
    final text = (value ?? '').toString().trim();

    if (text.isEmpty) return '-';

    return text.split(RegExp(r'\s+')).map((kata) {
      if (kata.isEmpty) return kata;

      return kata[0].toUpperCase() + kata.substring(1).toLowerCase();
    }).join(' ');
  }

  String _tanggal(dynamic value) {
    if (value == null) return 'Waktu tidak tersedia';

    DateTime? date;

    if (value is int || value is double) {
      final timestamp = value.toInt();

      date = DateTime.fromMillisecondsSinceEpoch(
        timestamp > 9999999999 ? timestamp : timestamp * 1000,
      );
    } else {
      date = DateTime.tryParse(value.toString());
    }

    if (date == null) return value.toString();

    final local = date.toLocal();

    return '${local.day.toString().padLeft(2, '0')}/'
        '${local.month.toString().padLeft(2, '0')}/'
        '${local.year} '
        '${local.hour.toString().padLeft(2, '0')}:'
        '${local.minute.toString().padLeft(2, '0')}';
  }

  Color _warnaStatus(dynamic status) {
    final nilai = (status ?? '').toString().toLowerCase();

    if (nilai.contains('penuh') || nilai.contains('bahaya')) {
      return danger;
    }

    if (nilai.contains('kotor') || nilai.contains('netral')) {
      return warning;
    }

    if (nilai.contains('bersih') || nilai.contains('aman')) {
      return success;
    }

    return const Color(0xFF2584C7);
  }

  Widget _barisInfo(
    BuildContext context,
    String label,
    dynamic value,
  ) {
    if (value == null || value.toString().trim().isEmpty) {
      return const SizedBox.shrink();
    }

    final colors = Theme.of(context).colorScheme;

    return Padding(
      padding: const EdgeInsets.only(top: 9),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 115,
            child: Text(
              label,
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          Text(
            ': ',
            style: TextStyle(
              color: colors.onSurfaceVariant,
              fontWeight: FontWeight.w600,
            ),
          ),
          Expanded(
            child: Text(
              value.toString(),
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: colors.onSurface,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuRiwayat(
    BuildContext context,
    Map<String, dynamic> item,
  ) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final sumber = _nilai(item['sumber']);
    final waktu = _tanggal(item['at'] ?? item['diterima']);

    final status = item['status_air'] ??
        item['status_sensor_air'] ??
        item['level_air'] ??
        item['level_sampah'] ??
        item['deteksi'] ??
        'Data pemantauan';

    final warna = _warnaStatus(status);

    return Container(
      margin: const EdgeInsets.only(bottom: 13),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(17),
        border: Border.all(
          color: colors.outlineVariant,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: isDark ? 0.16 : 0.035,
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
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: colors.primary.withValues(alpha: 0.09),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  Icons.history_rounded,
                  color: colors.primary,
                  size: 21,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Text(
                  sumber,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Icon(
                Icons.access_time_rounded,
                size: 15,
                color: colors.onSurfaceVariant,
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  waktu,
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Divider(
            height: 1,
            color: colors.outlineVariant,
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.symmetric(
              horizontal: 12,
              vertical: 8,
            ),
            decoration: BoxDecoration(
              color: warna.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: warna,
                    shape: BoxShape.circle,
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  _titleCase(status),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: warna,
                  ),
                ),
              ],
            ),
          ),
          _barisInfo(context, 'Ketinggian air', item['air']),
          _barisInfo(context, 'Jarak sensor', item['jarak_sensor_cm']),
          _barisInfo(context, 'Kekeruhan', item['keruh']),
          _barisInfo(context, 'Nilai ADC', item['nilai_adc']),
          _barisInfo(
            context,
            'Pencahayaan',
            item['lux'] ?? item['cahaya'],
          ),
          _barisInfo(context, 'Deteksi sampah', item['deteksi']),
          _barisInfo(context, 'Confidence', item['confidence']),
        ],
      ),
    );
  }

  Widget _kontenRiwayat(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    if (_loading) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 40),
        child: Center(
          child: CircularProgressIndicator(
            color: colors.primary,
          ),
        ),
      );
    }

    if (_error != null) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 30),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.error_outline,
              color: danger,
              size: 48,
            ),
            const SizedBox(height: 12),
            Text(
              _error!,
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colors.onSurface,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 12),
            ElevatedButton.icon(
              onPressed: _ambilRiwayat,
              icon: const Icon(Icons.refresh_rounded),
              label: const Text('Coba lagi'),
            ),
          ],
        ),
      );
    }

    if (_riwayat.isEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 40),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              Icons.history_rounded,
              size: 64,
              color: colors.primary,
            ),
            const SizedBox(height: 12),
            Text(
              'Belum ada riwayat pemantauan.',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      );
    }

    return Column(
      children: [
        ..._riwayat.map(
          (item) => _kartuRiwayat(context, item),
        ),
        Padding(
          padding: const EdgeInsets.only(
            top: 4,
            bottom: 16,
          ),
          child: Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _page > 1 ? _halamanSebelumnya : null,
                  icon: const Icon(Icons.chevron_left),
                  label: const Text('Sebelumnya'),
                ),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                ),
                child: Text(
                  '$_page / $_lastPage',
                  style: TextStyle(
                    color: colors.onSurface,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _page < _lastPage ? _halamanBerikutnya : null,
                  icon: const Icon(Icons.chevron_right),
                  label: const Text('Berikutnya'),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    const raidasBlue = Color(0xFF2962DF);

    final appBarColor = isDark ? colors.surface : raidasBlue;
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
          icon: Icon(
            Icons.menu_rounded,
            color: appBarForeground,
          ),
          tooltip: 'Buka menu',
        ),
        title: Text(
          'Riwayat Pemantauan',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: appBarForeground,
          ),
        ),
      ),
      body: SingleChildScrollView(
        keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Riwayat',
              style: TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.bold,
                color: colors.onSurface,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              'Lihat catatan pemantauan sensor dan hasil kamera '
              'RAIDAS berdasarkan waktu pencatatan.',
              style: TextStyle(
                fontSize: 13,
                color: colors.onSurfaceVariant,
                height: 1.5,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 20),
            TextField(
              controller: _searchController,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _cari(),
              style: TextStyle(
                color: colors.onSurface,
                fontSize: 14,
              ),
              cursorColor: colors.primary,
              decoration: InputDecoration(
                hintText: 'Cari riwayat...',
                hintStyle: TextStyle(
                  color: colors.onSurfaceVariant,
                ),
                prefixIcon: Icon(
                  Icons.search,
                  color: colors.onSurfaceVariant,
                ),
                suffixIcon: IconButton(
                  icon: const Icon(Icons.arrow_forward),
                  onPressed: _cari,
                ),
                filled: true,
                fillColor: colors.surface,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(
                    color: colors.outlineVariant,
                  ),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(
                    color: colors.outlineVariant,
                  ),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(
                    color: colors.primary,
                    width: 1.5,
                  ),
                ),
              ),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _sumber,
              dropdownColor: colors.surface,
              style: TextStyle(
                color: colors.onSurface,
                fontSize: 14,
              ),
              decoration: InputDecoration(
                labelText: 'Filter sumber',
                labelStyle: TextStyle(
                  color: colors.onSurfaceVariant,
                ),
                filled: true,
                fillColor: colors.surface,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(
                    color: colors.outlineVariant,
                  ),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(
                    color: colors.outlineVariant,
                  ),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide(
                    color: colors.primary,
                    width: 1.5,
                  ),
                ),
              ),
              items: const [
                DropdownMenuItem(
                  value: '',
                  child: Text('Semua sumber'),
                ),
                DropdownMenuItem(
                  value: 'Otomatis',
                  child: Text('Otomatis'),
                ),
                DropdownMenuItem(
                  value: 'Langsung',
                  child: Text('Langsung'),
                ),
                DropdownMenuItem(
                  value: 'kamera_esp32-01',
                  child: Text('Kamera ESP32'),
                ),
              ],
              onChanged: _ubahSumber,
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Total: $_total riwayat',
                    style: TextStyle(
                      color: colors.onSurfaceVariant,
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                IconButton(
                  onPressed: _loading ? null : _ambilRiwayat,
                  icon: const Icon(Icons.refresh),
                  tooltip: 'Muat ulang',
                  color: colors.primary,
                ),
              ],
            ),
            const SizedBox(height: 4),
            _kontenRiwayat(context),
          ],
        ),
      ),
    );
  }
}
