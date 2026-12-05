import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';

class CahayaPage extends StatelessWidget {
  const CahayaPage({super.key});

  static const Color navy = Color(0xFF00007A);
  static const Color background = Color(0xFFF5F7FC);

  Color _warnaKondisi(String status) {
    switch (status.toUpperCase()) {
      case 'TERANG':
        return const Color(0xFF008A50);
      case 'GELAP':
        return const Color(0xFFB7791F);
      default:
        return Colors.grey;
    }
  }

  Color _warnaLampu(String status) {
    switch (status.toUpperCase()) {
      case 'MENYALA':
      case 'ON':
        return const Color(0xFF008A50);
      case 'MATI':
      case 'OFF':
        return const Color(0xFFB7791F);
      default:
        return Colors.grey;
    }
  }

  Widget _kartuInformasi({
    required IconData ikon,
    required String judul,
    required String nilai,
    required Color warna,
    String? satuan,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: navy.withValues(alpha: 0.05),
            blurRadius: 14,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              color: warna.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(15),
            ),
            child: Icon(ikon, color: warna, size: 28),
          ),
          const SizedBox(width: 15),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  judul,
                  style: const TextStyle(
                    fontSize: 13,
                    color: Colors.black54,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  nilai,
                  style: TextStyle(
                    fontSize: 21,
                    fontWeight: FontWeight.bold,
                    color: warna,
                  ),
                ),
              ],
            ),
          ),
          if (satuan != null)
            Text(
              satuan,
              style: const TextStyle(
                fontSize: 13,
                color: Colors.black54,
              ),
            ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ref = FirebaseDatabase.instance.ref('RAIDAS/pencahayaan');

    return Scaffold(
      backgroundColor: background,
      appBar: AppBar(
        title: const Text(
          'Pemantauan Cahaya',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            color: Colors.white,
          ),
        ),
        backgroundColor: navy,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: ref.onValue,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return const Center(
              child: Text('Gagal Memuat Data Cahaya'),
            );
          }

          if (snapshot.connectionState == ConnectionState.waiting &&
              !snapshot.hasData) {
            return const Center(
              child: CircularProgressIndicator(),
            );
          }

          final data = snapshot.data?.snapshot.value;

          if (data == null || data is! Map) {
            return const Center(
              child: Text('Data Cahaya Belum Tersedia'),
            );
          }

          final intensitas = data['intensitas_cahaya'];
          final statusCahaya =
              (data['status_cahaya'] ?? 'TIDAK DIKETAHUI').toString();
          final statusLampu =
              (data['status_lampu'] ?? 'TIDAK DIKETAHUI').toString();

          final nilaiIntensitas = intensitas is num
              ? intensitas.toStringAsFixed(2)
              : (double.tryParse('$intensitas')?.toStringAsFixed(2) ??
                  'Belum Tersedia');

          final warnaCahaya = _warnaKondisi(statusCahaya);
          final warnaLampu = _warnaLampu(statusLampu);

          return RefreshIndicator(
            onRefresh: () async {
              await ref.get();
            },
            child: ListView(
              padding: const EdgeInsets.all(18),
              children: [
                const Text(
                  'Kondisi Pencahayaan',
                  style: TextStyle(
                    fontSize: 19,
                    fontWeight: FontWeight.bold,
                    color: navy,
                  ),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Informasi intensitas cahaya dan kondisi lampu secara realtime.',
                  style: TextStyle(
                    fontSize: 13,
                    color: Colors.black54,
                  ),
                ),
                const SizedBox(height: 20),
                _kartuInformasi(
                  ikon: Icons.light_mode_rounded,
                  judul: 'Intensitas Cahaya',
                  nilai: nilaiIntensitas,
                  satuan: 'Lux',
                  warna: const Color(0xFFDAA520),
                ),
                const SizedBox(height: 14),
                _kartuInformasi(
                  ikon: Icons.wb_twilight_rounded,
                  judul: 'Kondisi Cahaya',
                  nilai: statusCahaya.toUpperCase() == 'GELAP'
                      ? 'Gelap'
                      : statusCahaya.toUpperCase() == 'TERANG'
                          ? 'Terang'
                          : statusCahaya,
                  warna: warnaCahaya,
                ),
                const SizedBox(height: 14),
                _kartuInformasi(
                  ikon: Icons.lightbulb_rounded,
                  judul: 'Status Lampu LED',
                  nilai: statusLampu.toUpperCase() == 'MATI'
                      ? 'Mati'
                      : statusLampu.toUpperCase() == 'MENYALA'
                          ? 'Menyala'
                          : statusLampu,
                  warna: warnaLampu,
                ),
                const SizedBox(height: 20),
                Container(
                  padding: const EdgeInsets.all(15),
                  decoration: BoxDecoration(
                    color: navy.withValues(alpha: 0.06),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: const Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.info_outline_rounded,
                        color: navy,
                      ),
                      SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          'Data diperbarui secara otomatis mengikuti perubahan pada Firebase.',
                          style: TextStyle(
                            fontSize: 12,
                            color: navy,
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
      ),
    );
  }
}
