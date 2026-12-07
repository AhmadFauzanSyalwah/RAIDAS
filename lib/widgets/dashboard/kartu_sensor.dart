import 'package:flutter/material.dart';

class KartuSensor extends StatelessWidget {
  final IconData ikon;
  final String judul;
  final String nilai;
  final String satuan;
  final List<Widget> rincian;

  const KartuSensor({
    super.key,
    required this.ikon,
    required this.judul,
    required this.nilai,
    required this.satuan,
    required this.rincian,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: const Duration(milliseconds: 500),
      curve: Curves.easeOutCubic,
      builder: (context, animation, child) {
        return Opacity(
          opacity: animation,
          child: Transform.translate(
            offset: Offset(0, 12 * (1 - animation)),
            child: child,
          ),
        );
      },
      child: Card(
        margin: EdgeInsets.zero,
        elevation: isDark ? 0 : 1,
        shadowColor: colors.primary.withValues(alpha: 0.08),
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
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: colors.primary.withValues(alpha: 0.10),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Icon(
                      ikon,
                      color: colors.primary,
                      size: 24,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      judul,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: colors.onSurface,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              RichText(
                text: TextSpan(
                  style: TextStyle(
                    color: colors.onSurface,
                    fontSize: 29,
                    fontWeight: FontWeight.bold,
                  ),
                  children: [
                    TextSpan(text: nilai),
                    TextSpan(
                      text: satuan,
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.normal,
                        color: colors.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              Divider(
                height: 1,
                color: colors.outlineVariant,
              ),
              const SizedBox(height: 12),
              ...rincian,
            ],
          ),
        ),
      ),
    );
  }
}
