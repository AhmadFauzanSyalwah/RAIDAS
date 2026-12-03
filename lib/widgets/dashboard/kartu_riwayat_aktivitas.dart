import 'package:flutter/material.dart';

class KartuRiwayatAktivitas extends StatelessWidget {
  final List<dynamic> riwayat;
  final String Function(dynamic) formatWaktu;
  final String Function(dynamic) formatNilai;

  const KartuRiwayatAktivitas({
    super.key,
    required this.riwayat,
    required this.formatWaktu,
    required this.formatNilai,
  });

  static const Color navy = Color(0xFF142D59);
  static const Color blue = Color(0xFF2456A6);

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 1,
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: const BorderSide(color: Color(0xFFE5EAF3)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Pemantauan terbaru',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color: navy,
                    ),
                  ),
                ),
                Text(
                  '${riwayat.length} data',
                  style: const TextStyle(
                    color: Colors.black54,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
            const Divider(height: 22),
            if (riwayat.isEmpty)
              const Padding(
                padding: EdgeInsets.all(12),
                child: Text(
                  'Belum ada riwayat pemantauan.',
                ),
              )
            else
              ...riwayat.take(6).map((item) {
                final baris = item is Map
                    ? Map<String, dynamic>.from(item)
                    : <String, dynamic>{};

                return ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFE8EEF9),
                    child: Icon(
                      Icons.history,
                      color: blue,
                    ),
                  ),
                  title: Text(
                    formatNilai(baris['status']),
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      fontSize: 14,
                    ),
                  ),
                  subtitle: Text(
                    formatWaktu(
                      baris['at'] ?? baris['waktu_prediksi'],
                    ),
                  ),
                  dense: true,
                );
              }),
          ],
        ),
      ),
    );
  }
}
