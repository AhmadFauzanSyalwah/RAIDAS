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

    final warnaStatus =
        adaData ? const Color(0xFF20A477) : const Color(0xFFE6A23C);

    final nilaiProgress = progress.clamp(0.0, 1.0).toDouble();

    return Card(
      margin: EdgeInsets.zero,
      elevation: isDark ? 0 : 1,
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
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: colors.primary.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Icon(
                    Icons.update_rounded,
                    color: colors.primary,
                    size: 23,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Waktu pembaruan',
                    style: TextStyle(
                      color: colors.onSurfaceVariant,
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Text(
              waktu,
              style: TextStyle(
                fontSize: 19,
                fontWeight: FontWeight.bold,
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
                color: colors.primary,
              ),
            ),
            const SizedBox(height: 12),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(
                  adaData ? Icons.check_circle_rounded : Icons.schedule_rounded,
                  size: 17,
                  color: warnaStatus,
                ),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    adaData
                        ? 'Data pemantauan berhasil diterima dari perangkat.'
                        : 'Menunggu data pertama dari perangkat.',
                    style: TextStyle(
                      fontSize: 12,
                      color: warnaStatus,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
