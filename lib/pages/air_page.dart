import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';

import '../widgets/dashboard/kartu_pemantauan_sensor.dart';

class AirPage extends StatelessWidget {
  const AirPage({super.key});

  static const Color navy = Color(0xFF00007A);
  static const Color background = Color(0xFFEEF0FA);
  static const Color muted = Color(0xFF5B6192);

  String _nilai(
    dynamic value, {
    String kosong = 'Belum tersedia',
  }) {
    if (value == null || value.toString().trim().isEmpty) {
      return kosong;
    }

    return value.toString();
  }

  String _formatAngka(
    dynamic value, {
    int desimal = 1,
  }) {
    final angka = double.tryParse(value?.toString() ?? '');

    if (angka == null) return _nilai(value);

    return angka.toStringAsFixed(desimal).replaceAll('.', ',');
  }

  Widget _tampilanMemuat() {
    return const Center(
      child: CircularProgressIndicator(color: navy),
    );
  }

  Widget _tampilanError(String pesan) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.cloud_off_outlined,
              color: navy,
              size: 42,
            ),
            const SizedBox(height: 12),
            const Text(
              'Gagal mengambil data sensor Air',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: navy,
                fontWeight: FontWeight.bold,
                fontSize: 16,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              pesan,
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: muted,
                fontSize: 12,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _tampilanAir(Map<dynamic, dynamic> sensor) {
    final rawTinggi = sensor['ketinggian_air'];
    final rawKeruh = sensor['kekeruhan_air'];

    final tinggi = rawTinggi is Map
        ? Map<dynamic, dynamic>.from(rawTinggi)
        : <dynamic, dynamic>{};

    final keruh = rawKeruh is Map
        ? Map<dynamic, dynamic>.from(rawKeruh)
        : <dynamic, dynamic>{};

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 28),
      children: [
        const Text(
          'Pemantauan Air',
          style: TextStyle(
            color: navy,
            fontSize: 20,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 6),
        const Text(
          'Informasi kondisi ketinggian dan kekeruhan air secara langsung.',
          style: TextStyle(
            color: muted,
            fontSize: 13,
          ),
        ),
        const SizedBox(height: 20),
        KartuPemantauanSensor(
          ketinggianAir: _formatAngka(
            tinggi['tinggi_air_cm'],
          ),
          statusSensorAir: _nilai(
            tinggi['status_sensor'],
          ),
          kategoriAir: _nilai(
            tinggi['status_air'],
          ),
          nilaiKekeruhan: _formatAngka(
            keruh['nilai_adc'],
            desimal: 0,
          ),
          teganganAdc: _formatAngka(
            keruh['tegangan_adc'],
            desimal: 3,
          ),
          statusSensorKekeruhan: _nilai(
            keruh['status_kekeruhan'],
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
          'Pemantauan Air',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: FirebaseDatabase.instance.ref('RAIDAS').onValue,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return _tampilanMemuat();
          }

          if (snapshot.hasError) {
            return _tampilanError(
              snapshot.error.toString(),
            );
          }

          final rawSensor = snapshot.data?.snapshot.value;

          if (rawSensor is! Map) {
            return _tampilanError(
              'Data sensor Firebase tidak tersedia.',
            );
          }

          final sensor = Map<dynamic, dynamic>.from(rawSensor);

          return _tampilanAir(sensor);
        },
      ),
    );
  }
}
