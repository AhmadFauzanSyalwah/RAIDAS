import 'package:flutter/material.dart';

class KartuRiwayatAktivitas extends StatelessWidget {
  final List<dynamic> riwayat;
  final String Function(dynamic) formatWaktu;
  final String Function(dynamic) formatNilai;
  final int? totalData;

  const KartuRiwayatAktivitas({
    super.key,
    required this.riwayat,
    required this.formatWaktu,
    required this.formatNilai,
    this.totalData,
  });

  static const Color navy = Color(0xFF00007A);
  static const Color blue = Color(0xFF0000CC);
  static const Color muted = Color(0xFF5B6192);

  String _titleCase(String value) {
    final teks = value.trim();

    if (teks.isEmpty) return 'Belum tersedia';

    return teks.split(RegExp(r'\s+')).map((kata) {
      if (kata.isEmpty) return kata;

      return '${kata[0].toUpperCase()}'
          '${kata.substring(1).toLowerCase()}';
    }).join(' ');
  }

  Color _warnaStatus(String? status) {
    final nilai = (status ?? '').toLowerCase().trim();

    if (nilai.contains('penuh')) {
      return Colors.red;
    }

    if (nilai.contains('kotor')) {
      return Colors.amber;
    }

    if (nilai.contains('bersih')) {
      return Colors.green;
    }

    return Colors.blue;
  }

  @override
  Widget build(BuildContext context) {
    final daftarRiwayat = riwayat.take(6).toList();
    final jumlahData = totalData ?? riwayat.length;

    return Card(
      margin: EdgeInsets.zero,
      elevation: 2,
      shadowColor: navy.withValues(alpha: 0.07),
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: const BorderSide(
          color: Color(0xFFE5EAF3),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Pemantauan terbaru',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 15,
                      color: navy,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEEF0FA),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '$jumlahData Data',
                    style: const TextStyle(
                      color: navy,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            const Divider(
              height: 1,
              color: Color(0xFFE5EAF3),
            ),
            const SizedBox(height: 8),
            if (daftarRiwayat.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 18),
                child: Center(
                  child: Column(
                    children: [
                      Icon(
                        Icons.history_rounded,
                        size: 30,
                        color: muted,
                      ),
                      SizedBox(height: 8),
                      Text(
                        'Belum ada riwayat pemantauan.',
                        style: TextStyle(
                          color: muted,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
              )
            else
              ...daftarRiwayat.asMap().entries.map((entry) {
                final index = entry.key;
                final item = entry.value;

                final baris = item is Map
                    ? Map<String, dynamic>.from(item)
                    : <String, dynamic>{};

                final statusAsli = formatNilai(baris['status']);
                final status = _titleCase(statusAsli);
                final warna = _warnaStatus(statusAsli);

                return TweenAnimationBuilder<double>(
                  key: ValueKey(index),
                  tween: Tween(begin: 0, end: 1),
                  duration: Duration(
                    milliseconds: 300 + (index * 70),
                  ),
                  curve: Curves.easeOutCubic,
                  builder: (context, animation, child) {
                    return Opacity(
                      opacity: animation,
                      child: Transform.translate(
                        offset: Offset(0, 8 * (1 - animation)),
                        child: child,
                      ),
                    );
                  },
                  child: Column(
                    children: [
                      ListTile(
                        contentPadding: EdgeInsets.zero,
                        minLeadingWidth: 42,
                        leading: Container(
                          width: 40,
                          height: 40,
                          decoration: BoxDecoration(
                            color: warna.withValues(alpha: 0.10),
                            borderRadius: BorderRadius.circular(13),
                          ),
                          child: Icon(
                            Icons.history_rounded,
                            color: warna,
                            size: 21,
                          ),
                        ),
                        title: Text(
                          status,
                          style: TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 13,
                            color: warna,
                          ),
                        ),
                        subtitle: Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text(
                            formatWaktu(
                              baris['at'] ?? baris['waktu_prediksi'],
                            ),
                            style: const TextStyle(
                              color: muted,
                              fontSize: 11,
                            ),
                          ),
                        ),
                        dense: true,
                      ),
                      if (index != daftarRiwayat.length - 1)
                        const Divider(
                          height: 1,
                          indent: 52,
                          color: Color(0xFFEFF1F7),
                        ),
                    ],
                  ),
                );
              }),
          ],
        ),
      ),
    );
  }
}
