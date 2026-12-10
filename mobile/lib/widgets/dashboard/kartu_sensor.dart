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

    const warnaAksen = Color(0xFF2962DF);

    final warnaBorder = colors.outlineVariant.withValues(
      alpha: isDark ? 0.65 : 0.8,
    );

    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: const Duration(milliseconds: 450),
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
      child: Card(
        margin: EdgeInsets.zero,
        elevation: isDark ? 1 : 0,
        shadowColor: Colors.black.withValues(alpha: 0.10),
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
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: warnaAksen.withValues(alpha: 0.10),
                      borderRadius: BorderRadius.circular(13),
                      border: Border.all(
                        color: warnaAksen.withValues(alpha: 0.08),
                      ),
                    ),
                    child: Icon(
                      ikon,
                      color: warnaAksen,
                      size: 23,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      judul,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        height: 1.4,
                        color: colors.onSurface,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 22),
              RichText(
                text: TextSpan(
                  style: TextStyle(
                    color: colors.onSurface,
                    fontSize: 30,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.6,
                  ),
                  children: [
                    TextSpan(text: nilai),
                    TextSpan(
                      text: satuan,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w500,
                        letterSpacing: 0,
                        color: colors.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),
              Divider(
                height: 1,
                thickness: 1,
                color: warnaBorder,
              ),
              const SizedBox(height: 14),
              ...rincian,
            ],
          ),
        ),
      ),
    );
  }
}
