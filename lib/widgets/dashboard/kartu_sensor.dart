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

  static const Color navy = Color(0xFF00007A);
  static const Color blue = Color(0xFF0000CC);
  static const Color page = Color(0xFFEEF0FA);

  @override
  Widget build(BuildContext context) {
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
        elevation: 2,
        shadowColor: navy.withValues(alpha: 0.08),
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
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: page,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Icon(
                      ikon,
                      color: blue,
                      size: 24,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      judul,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.bold,
                        color: navy,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              RichText(
                text: TextSpan(
                  style: const TextStyle(
                    color: navy,
                    fontSize: 29,
                    fontWeight: FontWeight.bold,
                  ),
                  children: [
                    TextSpan(text: nilai),
                    TextSpan(
                      text: satuan,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.normal,
                        color: Color(0xFF5B6192),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              const Divider(
                height: 1,
                color: Color(0xFFE5EAF3),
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
