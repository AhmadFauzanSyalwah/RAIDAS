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
      return const Color(0xFFE05252);
    }

    if (nilai.contains('kotor')) {
      return const Color(0xFFE6A23C);
    }

    if (nilai.contains('bersih')) {
      return const Color(0xFF20A477);
    }

    return const Color(0xFF2584C7);
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    final daftarRiwayat = riwayat.take(6).toList();
    final jumlahData = totalData ?? riwayat.length;

    return Card(
      margin: EdgeInsets.zero,
      elevation: 2,
      shadowColor: colors.primary.withValues(alpha: 0.07),
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: colors.outlineVariant,
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Pemantauan terbaru',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 15,
                      color: colors.onSurface,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: colors.primary.withValues(alpha: 0.09),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '$jumlahData Data',
                    style: TextStyle(
                      color: colors.primary,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Divider(
              height: 1,
              color: colors.outlineVariant,
            ),
            const SizedBox(height: 8),
            if (daftarRiwayat.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 18),
                child: Center(
                  child: Column(
                    children: [
                      Icon(
                        Icons.history_rounded,
                        size: 30,
                        color: colors.onSurfaceVariant,
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Belum ada riwayat pemantauan.',
                        style: TextStyle(
                          color: colors.onSurfaceVariant,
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
                            style: TextStyle(
                              color: colors.onSurfaceVariant,
                              fontSize: 11,
                            ),
                          ),
                        ),
                        dense: true,
                      ),
                      if (index != daftarRiwayat.length - 1)
                        Divider(
                          height: 1,
                          indent: 52,
                          color: colors.outlineVariant.withValues(
                            alpha: 0.7,
                          ),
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
