import 'package:flutter/material.dart';
import 'package:raidas_mobile/models/level.dart';
import 'package:raidas_mobile/theme/app_theme.dart';

class LevelBadge extends StatelessWidget {
  const LevelBadge(this.level, {super.key});
  final Level level;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
      decoration: BoxDecoration(
        color: level.bg,
        borderRadius: BorderRadius.circular(99),
      ),
      child: Text(level.label, style: inter(12, w: FontWeight.w600, c: level.fg)),
    );
  }
}
