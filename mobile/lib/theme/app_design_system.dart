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

  // Tipografi global
  static TextTheme _buildTextTheme({
    required Brightness brightness,
    required Color textColor,
  }) {
    final baseTheme = brightness == Brightness.light
        ? ThemeData.light().textTheme
        : ThemeData.dark().textTheme;

    return GoogleFonts.interTextTheme(baseTheme)
        .apply(
          bodyColor: textColor,
          displayColor: textColor,
        )
        .copyWith(
          displayLarge: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).displayLarge,
            fontWeight: FontWeight.w700,
          ),
          displayMedium: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).displayMedium,
            fontWeight: FontWeight.w700,
          ),
          displaySmall: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).displaySmall,
            fontWeight: FontWeight.w700,
          ),
          headlineLarge: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).headlineLarge,
            fontWeight: FontWeight.w700,
          ),
          headlineMedium: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).headlineMedium,
            fontWeight: FontWeight.w700,
          ),
          headlineSmall: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).headlineSmall,
            fontWeight: FontWeight.w700,
          ),
          titleLarge: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).titleLarge,
            fontWeight: FontWeight.w700,
          ),
          titleMedium: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).titleMedium,
            fontWeight: FontWeight.w700,
          ),
          titleSmall: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).titleSmall,
            fontWeight: FontWeight.w600,
          ),
          bodyLarge: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).bodyLarge,
            fontWeight: FontWeight.w600,
          ),
          bodyMedium: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).bodyMedium,
            fontWeight: FontWeight.w600,
          ),
          bodySmall: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).bodySmall,
            fontWeight: FontWeight.w500,
          ),
          labelLarge: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).labelLarge,
            fontWeight: FontWeight.w700,
          ),
          labelMedium: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).labelMedium,
            fontWeight: FontWeight.w600,
          ),
          labelSmall: GoogleFonts.inter(
            textStyle: GoogleFonts.interTextTheme(baseTheme).labelSmall,
            fontWeight: FontWeight.w600,
          ),
        );
  }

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
      textTheme: _buildTextTheme(
        brightness: Brightness.light,
        textColor: lightText,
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
      textTheme: _buildTextTheme(
        brightness: Brightness.dark,
        textColor: darkText,
      ),
    );
  }
}
