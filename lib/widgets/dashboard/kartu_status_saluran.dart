import 'package:flutter/material.dart';

class KartuStatusSaluran extends StatelessWidget {
  final String status;

  const KartuStatusSaluran({
    super.key,
    required this.status,
  });

  Color _warnaStatus() {
    switch (status.toUpperCase()) {
      case 'AMAN':
        return const Color(0xFF20A477);
      case 'SIAGA':
        return const Color(0xFFE6A23C);
      case 'BAHAYA':
        return const Color(0xFFE05252);
      default:
        return const Color(0xFF718096);
    }
  }

  IconData _ikonStatus() {
    switch (status.toUpperCase()) {
      case 'AMAN':
        return Icons.check_circle_outline_rounded;
      case 'SIAGA':
        return Icons.warning_amber_rounded;
      case 'BAHAYA':
        return Icons.error_outline_rounded;
      default:
        return Icons.water_drop_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final warnaStatus = _warnaStatus();
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return AnimatedContainer(
      duration: const Duration(milliseconds: 450),
      curve: Curves.easeOutCubic,
      width: double.infinity,
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isDark
              ? const [
                  Color(0xFF182633),
                  Color(0xFF123B63),
                  Color(0xFF101820),
                ]
              : const [
                  Color(0xFF123B63),
                  Color(0xFF1A5688),
                  Color(0xFF2584C7),
                ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF123B63).withValues(alpha: 0.16),
            blurRadius: 18,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'STATUS KONDISI SALURAN',
                  style: TextStyle(
                    color: Colors.white70,
                    fontSize: 11,
                    letterSpacing: 1.2,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 14),
                AnimatedSwitcher(
                  duration: const Duration(milliseconds: 350),
                  transitionBuilder: (child, animation) {
                    return FadeTransition(
                      opacity: animation,
                      child: SlideTransition(
                        position: Tween<Offset>(
                          begin: const Offset(0, 0.15),
                          end: Offset.zero,
                        ).animate(animation),
                        child: child,
                      ),
                    );
                  },
                  child: Text(
                    status,
                    key: ValueKey(status),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 27,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const SizedBox(height: 7),
                const Text(
                  'Kondisi saluran drainase RAIDAS',
                  style: TextStyle(
                    color: Colors.white70,
                    fontSize: 13,
                  ),
                ),
                const SizedBox(height: 14),
                AnimatedContainer(
                  duration: const Duration(milliseconds: 350),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 11,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: warnaStatus.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: warnaStatus.withValues(alpha: 0.65),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        _ikonStatus(),
                        size: 15,
                        color: Colors.white,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        status,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Container(
            width: 62,
            height: 62,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.12),
              shape: BoxShape.circle,
              border: Border.all(
                color: Colors.white.withValues(alpha: 0.2),
                width: 1,
              ),
            ),
            child: Icon(
              _ikonStatus(),
              color: Colors.white,
              size: 32,
            ),
          ),
        ],
      ),
    );
  }
}
