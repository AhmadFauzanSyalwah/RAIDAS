import 'package:flutter/material.dart';

class KartuPembaruan extends StatelessWidget {
  final String waktu;
  final bool adaData;

  const KartuPembaruan({
    super.key,
    required this.waktu,
    required this.adaData,
  });

  static const Color navy = Color(0xFF00007A);
  static const Color blue = Color(0xFF0000CC);
  static const Color muted = Color(0xFF5B6192);

  @override
  Widget build(BuildContext context) {
    final warnaStatus =
        adaData ? const Color(0xFF008A50) : const Color(0xFFB7791F);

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
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: const Color(0xFFEEF0FA),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: const Icon(
                    Icons.update_rounded,
                    color: blue,
                    size: 23,
                  ),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Text(
                    'Waktu pembaruan',
                    style: TextStyle(
                      color: muted,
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
              style: const TextStyle(
                fontSize: 19,
                fontWeight: FontWeight.bold,
                color: navy,
              ),
            ),
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: TweenAnimationBuilder<double>(
                tween: Tween(
                  begin: 0,
                  end: adaData ? 1 : 0,
                ),
                duration: const Duration(milliseconds: 600),
                curve: Curves.easeOutCubic,
                builder: (context, value, child) {
                  return LinearProgressIndicator(
                    value: value,
                    minHeight: 7,
                    backgroundColor: const Color(0xFFE7ECF5),
                    color: blue,
                  );
                },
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
