
import 'package:firebase_database/firebase_database.dart';
import 'package:flutter/material.dart';

class DetailKekeruhanAirPage extends StatelessWidget {
  const DetailKekeruhanAirPage({super.key});

  static const Color navy = Color(0xFF00007A);
  static const Color background = Color(0xFFEEF0FA);
  static const Color muted = Color(0xFF5B6192);

  String _nilai(dynamic value) {
    if (value == null || value.toString().trim().isEmpty) {
      return 'Belum tersedia';
    }

    return value.toString();
  }

  String _angka(dynamic value) {
    if (value == null) return 'Belum tersedia';

    final angka = value is num
        ? value.toDouble()
        : double.tryParse(value.toString());

    if (angka == null) return _nilai(value);

    if (angka == angka.roundToDouble()) {
      return angka.toInt().toString();
    }

    return angka.toStringAsFixed(3)
        .replaceAll(RegExp(r'0+$'), '')
        .replaceAll(RegExp(r'\.$'), '')
        .replaceAll('.', ',');
  }

  Widget _kartu({
    required String judul,
    required Widget isi,
  }) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            judul,
            style: const TextStyle(
              color: navy,
              fontSize: 16,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 16),
          isi,
        ],
      ),
    );
  }

  Widget _baris(String label, String nilai) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                color: muted,
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: navy,
                fontSize: 13,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _isiSensor(Map<dynamic, dynamic> sensor) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _kartu(
          judul: 'Kekeruhan Air',
          isi: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Nilai ADC',
                style: TextStyle(
                  color: muted,
                  fontSize: 13,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                _angka(sensor['nilai_adc']),
                style: const TextStyle(
                  color: navy,
                  fontSize: 36,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'ADC',
                style: TextStyle(
                  color: muted,
                  fontSize: 12,
                ),
              ),
              const SizedBox(height: 22),
              _baris(
                'Tegangan ADC',
                '${_angka(sensor['tegangan_adc'])} V',
              ),
              _baris(
                'Tegangan sensor',
                '${_angka(sensor['tegangan_sensor'])} V',
              ),
              _baris(
                'Status sensor',
                _nilai(
                  sensor['status_sensor_keruh'] ??
                      sensor['status_sensor'],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        _kartu(
          judul: 'Informasi Kalibrasi',
          isi: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                Icons.info_outline,
                color: navy,
              ),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Nilai NTU belum tersedia karena sensor '
                  'belum dikalibrasi.',
                  style: TextStyle(
                    color: muted,
                    fontSize: 13,
                  ),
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
    return Scaffold(
      backgroundColor: background,
      appBar: AppBar(
        backgroundColor: navy,
        foregroundColor: Colors.white,
        elevation: 0,
        title: const Text(
          'Detail Kekeruhan Air',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: FirebaseDatabase.instance
            .ref('RAIDAS/kekeruhan_air')
            .onValue,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(color: navy),
            );
          }

          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(
                  'Gagal mengambil data Firebase:\n${snapshot.error}',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: navy),
                ),
              ),
            );
          }

          final raw = snapshot.data?.snapshot.value;

          if (raw is! Map) {
            return const Center(
              child: Text(
                'Data sensor kekeruhan belum tersedia.',
                style: TextStyle(color: navy),
              ),
            );
          }

          return _isiSensor(
            Map<dynamic, dynamic>.from(raw),
          );
        },
      ),
    );
  }
}
