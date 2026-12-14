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

    return const Color(0xFF2962DF);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final daftarRiwayat = riwayat.take(6).toList();
    final jumlahData = totalData ?? riwayat.length;

    final warnaBorder = colors.outlineVariant.withValues(
      alpha: isDark ? 0.65 : 0.8,
    );

    return Card(
      margin: EdgeInsets.zero,
      elevation: isDark ? 1 : 0,
      shadowColor: Colors.black.withValues(alpha: 0.12),
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: warnaBorder,
          width: 1,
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
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: colors.onSurface,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 11,
                    vertical: 7,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFF2962DF).withValues(alpha: 0.09),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '$jumlahData Data',
                    style: const TextStyle(
                      color: Color(0xFF2962DF),
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Divider(
              height: 1,
              color: warnaBorder,
            ),
            if (daftarRiwayat.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 28),
                child: Center(
                  child: Column(
                    children: [
                      Container(
                        width: 54,
                        height: 54,
                        decoration: BoxDecoration(
                          color:
                              const Color(0xFF2962DF).withValues(alpha: 0.07),
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: const Icon(
                          Icons.history_rounded,
                          size: 27,
                          color: Color(0xFF2962DF),
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Belum ada riwayat pemantauan',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: colors.onSurfaceVariant,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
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
                        contentPadding: const EdgeInsets.symmetric(
                          vertical: 4,
                        ),
                        minLeadingWidth: 42,
                        minVerticalPadding: 5,
                        leading: Container(
                          width: 42,
                          height: 42,
                          decoration: BoxDecoration(
                            color: warna.withValues(alpha: 0.10),
                            borderRadius: BorderRadius.circular(13),
                          ),
                          child: Icon(
                            Icons.history_rounded,
                            color: warna,
                            size: 20,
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
                          padding: const EdgeInsets.only(top: 5),
                          child: Text(
                            formatWaktu(
                              baris['at'] ?? baris['waktu_prediksi'],
                            ),
                            style: TextStyle(
                              color: colors.onSurfaceVariant,
                              fontSize: 11,
                              height: 1.4,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                        dense: true,
                      ),
                      if (index != daftarRiwayat.length - 1)
                        Divider(
                          height: 1,
                          indent: 54,
                          color: warnaBorder,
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
