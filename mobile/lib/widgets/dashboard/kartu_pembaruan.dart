import 'package:flutter/material.dart';

class KartuPembaruan extends StatelessWidget {
  final String waktu;
  final bool adaData;
  final double progress;

  const KartuPembaruan({
    super.key,
    required this.waktu,
    required this.adaData,
    this.progress = 0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    const warnaBiru = Color(0xFF2962DF);
    const warnaProgress = Color(0xFF81C784);

    final warnaStatus =
        adaData ? const Color(0xFF20A477) : const Color(0xFFE6A23C);

    final nilaiProgress = progress.clamp(0.0, 1.0).toDouble();

    return Card(
      margin: EdgeInsets.zero,
      elevation: isDark ? 1 : 0,
      shadowColor: Colors.black.withValues(alpha: 0.10),
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: colors.outlineVariant.withValues(
            alpha: isDark ? 0.65 : 0.8,
          ),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: warnaBiru.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: const Icon(
                    Icons.update_rounded,
                    color: warnaBiru,
                    size: 23,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Waktu pembaruan',
                        style: TextStyle(
                          color: colors.onSurface,
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        'Informasi pemantauan terakhir',
                        style: TextStyle(
                          color: colors.onSurfaceVariant,
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
                const Icon(
                  Icons.sensors_rounded,
                  color: warnaBiru,
                  size: 20,
                ),
              ],
            ),
            const SizedBox(height: 19),
            Text(
              waktu,
              style: TextStyle(
                fontSize: 21,
                fontWeight: FontWeight.w800,
                letterSpacing: -0.3,
                color: colors.onSurface,
              ),
            ),
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: LinearProgressIndicator(
                value: nilaiProgress,
                minHeight: 7,
                backgroundColor: colors.surfaceContainerHighest,
                color: warnaProgress,
              ),
            ),
            const SizedBox(height: 15),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(
                horizontal: 12,
                vertical: 12,
              ),
              decoration: BoxDecoration(
                color: warnaStatus.withValues(alpha: 0.09),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: warnaStatus.withValues(alpha: 0.20),
                ),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(
                    adaData
                        ? Icons.check_circle_rounded
                        : Icons.schedule_rounded,
                    size: 18,
                    color: warnaStatus,
                  ),
                  const SizedBox(width: 9),
                  Expanded(
                    child: Text(
                      adaData
                          ? 'Data pemantauan berhasil diterima dari perangkat.'
                          : 'Menunggu data pertama dari perangkat.',
                      style: TextStyle(
                        fontSize: 12,
                        height: 1.4,
                        color: warnaStatus,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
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
