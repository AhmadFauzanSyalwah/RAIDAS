import 'package:flutter/material.dart';
import '../services/riwayat_service.dart';

class RiwayatPemantauanPage extends StatefulWidget {
  const RiwayatPemantauanPage({super.key});

  @override
  State<RiwayatPemantauanPage> createState() => _RiwayatPemantauanPageState();
}

class _RiwayatPemantauanPageState extends State<RiwayatPemantauanPage> {
  static const Color navy = Color(0xFF00007A);
  static const Color background = Color(0xFFF5F7FC);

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
          _page = pagination['current_page'] ?? 1;
          _lastPage = pagination['last_page'] ?? 1;
          _total = pagination['total'] ?? 0;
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
      date = DateTime.fromMillisecondsSinceEpoch(
        value > 9999999999 ? value.toInt() : value.toInt() * 1000,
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
      return Colors.red;
    }

    if (nilai.contains('kotor') || nilai.contains('netral')) {
      return Colors.orange;
    }

    if (nilai.contains('bersih') || nilai.contains('aman')) {
      return Colors.green;
    }

    return navy;
  }

  Widget _barisInfo(String label, dynamic value) {
    if (value == null || value.toString().trim().isEmpty) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.only(top: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 115,
            child: Text(
              label,
              style: const TextStyle(
                color: Colors.black54,
                fontSize: 13,
              ),
            ),
          ),
          const Text(': '),
          Expanded(
            child: Text(
              value.toString(),
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuRiwayat(Map<String, dynamic> item) {
    final sumber = _nilai(item['sumber']);
    final waktu = _tanggal(item['at'] ?? item['diterima']);

    final status = item['status_air'] ??
        item['status_sensor_air'] ??
        item['level_air'] ??
        item['level_sampah'] ??
        item['deteksi'] ??
        'Data pemantauan';

    return Card(
      margin: const EdgeInsets.only(bottom: 14),
      elevation: 1,
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.history_rounded,
                  color: navy,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    sumber,
                    style: const TextStyle(
                      color: navy,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              waktu,
              style: const TextStyle(
                color: Colors.black54,
                fontSize: 12,
              ),
            ),
            const Divider(height: 22),
            Text(
              _titleCase(status),
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: _warnaStatus(status),
              ),
            ),
            _barisInfo('Ketinggian air', item['air']),
            _barisInfo('Jarak sensor', item['jarak_sensor_cm']),
            _barisInfo('Kekeruhan', item['keruh']),
            _barisInfo('Nilai ADC', item['nilai_adc']),
            _barisInfo(
              'Pencahayaan',
              item['lux'] ?? item['cahaya'],
            ),
            _barisInfo('Deteksi sampah', item['deteksi']),
            _barisInfo('Confidence', item['confidence']),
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
          'Riwayat Pemantauan',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Riwayat',
              style: TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: navy,
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'Lihat catatan pemantauan sensor dan hasil kamera '
              'RAIDAS berdasarkan waktu pencatatan.',
              style: TextStyle(
                fontSize: 14,
                color: Colors.black54,
                height: 1.5,
              ),
            ),
            const SizedBox(height: 20),
            TextField(
              controller: _searchController,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _cari(),
              decoration: InputDecoration(
                hintText: 'Cari riwayat...',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: IconButton(
                  icon: const Icon(Icons.arrow_forward),
                  onPressed: _cari,
                ),
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _sumber,
              decoration: InputDecoration(
                labelText: 'Filter sumber',
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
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
                    style: const TextStyle(
                      color: Colors.black54,
                    ),
                  ),
                ),
                IconButton(
                  onPressed: _loading ? null : _ambilRiwayat,
                  icon: const Icon(Icons.refresh),
                  tooltip: 'Muat ulang',
                ),
              ],
            ),
            const SizedBox(height: 4),
            Expanded(
              child: _loading
                  ? const Center(
                      child: CircularProgressIndicator(),
                    )
                  : _error != null
                      ? Center(
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(
                                Icons.error_outline,
                                color: Colors.red,
                                size: 48,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                _error!,
                                textAlign: TextAlign.center,
                              ),
                              const SizedBox(height: 12),
                              ElevatedButton(
                                onPressed: _ambilRiwayat,
                                child: const Text('Coba lagi'),
                              ),
                            ],
                          ),
                        )
                      : _riwayat.isEmpty
                          ? const Center(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.history_rounded,
                                    size: 64,
                                    color: navy,
                                  ),
                                  SizedBox(height: 12),
                                  Text(
                                    'Belum ada riwayat pemantauan.',
                                    textAlign: TextAlign.center,
                                  ),
                                ],
                              ),
                            )
                          : ListView.builder(
                              itemCount: _riwayat.length,
                              itemBuilder: (context, index) {
                                return _kartuRiwayat(
                                  _riwayat[index],
                                );
                              },
                            ),
            ),
            if (!_loading && _error == null && _riwayat.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 12),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    OutlinedButton.icon(
                      onPressed: _page > 1 ? _halamanSebelumnya : null,
                      icon: const Icon(Icons.chevron_left),
                      label: const Text('Sebelumnya'),
                    ),
                    Text('$_page / $_lastPage'),
                    OutlinedButton.icon(
                      onPressed: _page < _lastPage ? _halamanBerikutnya : null,
                      icon: const Icon(Icons.chevron_right),
                      label: const Text('Berikutnya'),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}
