import 'package:flutter/material.dart';

class KartuStatusSaluran extends StatelessWidget {
  final String status;
  final String deskripsi;

  const KartuStatusSaluran({
    super.key,
    required this.status,
    required this.deskripsi,
  });

  Color get _warnaStatus {
    switch (status.toUpperCase()) {
      case 'AMAN':
        return const Color(0xFF20A477);
      case 'SIAGA':
        return const Color(0xFFE6A23C);
      case 'BAHAYA':
        return const Color(0xFFE05252);
      default:
        return const Color(0xFF8292A8);
    }
  }

  IconData get _ikonStatus {
    switch (status.toUpperCase()) {
      case 'AMAN':
        return Icons.check_circle_rounded;
      case 'SIAGA':
        return Icons.warning_amber_rounded;
      case 'BAHAYA':
        return Icons.error_rounded;
      default:
        return Icons.water_drop_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final warna = _warnaStatus;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 300),
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: colors.outlineVariant.withValues(alpha: 0.65),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.035),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                Icons.sensors_rounded,
                color: colors.primary,
                size: 18,
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Text(
                  'STATUS KONDISI SALURAN',
                  style: TextStyle(
                    color: colors.onSurfaceVariant,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.7,
                  ),
                ),
              ),
              Container(
                width: 8,
                height: 8,
                decoration: BoxDecoration(
                  color: warna,
                  shape: BoxShape.circle,
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      status.toUpperCase(),
                      style: TextStyle(
                        color: warna,
                        fontSize: 27,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.3,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      deskripsi,
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 12,
                        height: 1.5,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Container(
                width: 54,
                height: 54,
                decoration: BoxDecoration(
                  color: warna.withValues(alpha: 0.10),
                  borderRadius: BorderRadius.circular(15),
                ),
                child: Icon(
                  _ikonStatus,
                  color: warna,
                  size: 28,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            padding: const EdgeInsets.symmetric(
              horizontal: 11,
              vertical: 8,
            ),
            decoration: BoxDecoration(
              color: warna.withValues(alpha: 0.09),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  _ikonStatus,
                  color: warna,
                  size: 15,
                ),
                const SizedBox(width: 7),
                Text(
                  'Kondisi $status',
                  style: TextStyle(
                    color: warna,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
