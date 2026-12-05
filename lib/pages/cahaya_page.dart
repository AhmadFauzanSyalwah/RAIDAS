import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';

class CahayaPage extends StatelessWidget {
  const CahayaPage({super.key});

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

  Widget _kartuInformasi(
    BuildContext context, {
    required IconData ikon,
    required String judul,
    required String nilai,
    required Color warna,
    String? satuan,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: colors.outlineVariant,
        ),
        boxShadow: [
          BoxShadow(
            color: colors.shadow.withValues(alpha: 0.04),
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
              color: warna.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(15),
            ),
            child: Icon(
              ikon,
              color: warna,
              size: 28,
            ),
          ),
          const SizedBox(width: 15),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  judul,
                  style: TextStyle(
                    fontSize: 13,
                    color: colors.onSurfaceVariant,
                    fontWeight: FontWeight.bold,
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
              style: TextStyle(
                fontSize: 13,
                color: colors.onSurfaceVariant,
              ),
            ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ref = FirebaseDatabase.instance.ref('RAIDAS/pencahayaan');
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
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
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: ref.onValue,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return Center(
              child: Text(
                'Gagal Memuat Data Cahaya',
                style: TextStyle(
                  color: colors.error,
                ),
              ),
            );
          }

          if (snapshot.connectionState == ConnectionState.waiting &&
              !snapshot.hasData) {
            return Center(
              child: CircularProgressIndicator(
                color: colors.primary,
              ),
            );
          }

          final data = snapshot.data?.snapshot.value;

          if (data == null || data is! Map) {
            return Center(
              child: Text(
                'Data Cahaya Belum Tersedia',
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                ),
              ),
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
            color: colors.primary,
            backgroundColor: colors.surface,
            onRefresh: () async {
              await ref.get();
            },
            child: ListView(
              padding: const EdgeInsets.all(18),
              children: [
                Text(
                  'Kondisi Pencahayaan',
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: colors.onSurface,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Informasi intensitas cahaya dan kondisi lampu secara realtime.',
                  style: TextStyle(
                    fontSize: 13,
                    color: colors.onSurfaceVariant,
                  ),
                ),
                const SizedBox(height: 20),
                _kartuInformasi(
                  context,
                  ikon: Icons.light_mode_rounded,
                  judul: 'Intensitas Cahaya',
                  nilai: nilaiIntensitas,
                  satuan: 'Lux',
                  warna: const Color(0xFFE6A23C),
                ),
                const SizedBox(height: 14),
                _kartuInformasi(
                  context,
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
                  context,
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
                    color: colors.primary.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(14),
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
                          'Data diperbarui secara otomatis mengikuti perubahan pada Firebase.',
                          style: TextStyle(
                            fontSize: 12,
                            color: colors.onSurface,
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
