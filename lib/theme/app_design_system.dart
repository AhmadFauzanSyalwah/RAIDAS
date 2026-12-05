import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class RaidasDesignSystem {
  RaidasDesignSystem._();

  // Warna utama
  static const Color navy = Color(0xFF123B63);
  static const Color blue = Color(0xFF2584C7);

  // Warna status
  static const Color success = Color(0xFF20A477);
  static const Color warning = Color(0xFFE6A23C);
  static const Color danger = Color(0xFFE05252);

  // Light mode
  static const Color lightBackground = Color(0xFFF5F7FA);
  static const Color lightSurface = Color(0xFFFFFFFF);
  static const Color lightText = Color(0xFF182633);
  static const Color lightMuted = Color(0xFF718096);
  static const Color lightBorder = Color(0xFFE3E9F0);

  // Dark mode
  static const Color darkBackground = Color(0xFF101820);
  static const Color darkSurface = Color(0xFF182633);
  static const Color darkText = Color(0xFFF1F5F9);
  static const Color darkMuted = Color(0xFF9AAABD);
  static const Color darkBorder = Color(0xFF304253);

  static ThemeData get lightTheme {
    final scheme = ColorScheme.fromSeed(
      seedColor: blue,
      brightness: Brightness.light,
      primary: navy,
      secondary: blue,
      surface: lightSurface,
      error: danger,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.light,
      colorScheme: scheme,
      scaffoldBackgroundColor: lightBackground,
      textTheme: GoogleFonts.interTextTheme(
        ThemeData.light().textTheme,
      ).apply(
        bodyColor: lightText,
        displayColor: lightText,
      ),
    );
  }

  static ThemeData get darkTheme {
    final scheme = ColorScheme.fromSeed(
      seedColor: blue,
      brightness: Brightness.dark,
      primary: const Color(0xFF69B8F0),
      secondary: const Color(0xFF69B8F0),
      surface: darkSurface,
      error: const Color(0xFFFF7777),
    );

    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      colorScheme: scheme,
      scaffoldBackgroundColor: darkBackground,
      textTheme: GoogleFonts.interTextTheme(
        ThemeData.dark().textTheme,
      ).apply(
        bodyColor: darkText,
        displayColor: darkText,
      ),
    );
  }
}
