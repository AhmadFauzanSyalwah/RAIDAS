import 'package:flutter/material.dart';
import 'package:raidas_mobile/theme/app_theme.dart';

enum Level { aman, netral, bahaya }

extension LevelX on Level {
  String get label => switch (this) {
        Level.aman => 'Aman',
        Level.netral => 'Netral',
        Level.bahaya => 'Bahaya',
      };
  Color get bg => switch (this) {
        Level.aman => const Color(0xFFD6F5E1),
        Level.netral => const Color(0xFFFFF0C2),
        Level.bahaya => const Color(0xFFF8B9B9),
      };
  Color get fg => switch (this) {
        Level.aman => const Color(0xFF0B7A3E),
        Level.netral => const Color(0xFF8A5A00),
        Level.bahaya => const Color(0xFF8A1C1C),
      };
  Color get dot => switch (this) {
        Level.aman => C.green,
        Level.netral => const Color(0xFFE8A400),
        Level.bahaya => const Color(0xFFE04848),
      };
}
