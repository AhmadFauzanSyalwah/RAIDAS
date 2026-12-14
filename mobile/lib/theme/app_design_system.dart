import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class RaidasDesignSystem {
  RaidasDesignSystem._();

  // Identitas warna RAIDAS mengikuti website
  static const Color navy = Color(0xFF2962DF);
  static const Color blue = Color(0xFF2962DF);

  // Warna status sensor
  static const Color success = Color(0xFF20A477);
  static const Color warning = Color(0xFFE6A23C);
  static const Color danger = Color(0xFFE05252);

  // Light mode
  static const Color lightBackground = Color(0xFFEEF0FA);
  static const Color lightSurface = Color(0xFFFFFFFF);
  static const Color lightText = Color(0xFF0F1340);
  static const Color lightMuted = Color(0xFF5B6192);
  static const Color lightBorder = Color(0xFFD5D9EA);

  // Dark mode
  static const Color darkBackground = Color(0xFF10143A);
  static const Color darkSurface = Color(0xFF191F46);
  static const Color darkText = Color(0xFFF1F3FF);
  static const Color darkMuted = Color(0xFFA7AED0);
  static const Color darkBorder = Color(0xFF30385F);

  static const Color darkBlue = Color(0xFF858BFF);

  // Tipografi global: Montserrat untuk judul, Inter untuk isi.
  static TextTheme _buildTextTheme({
    required Brightness brightness,
    required Color textColor,
  }) {
    final baseTheme = brightness == Brightness.light
        ? ThemeData.light().textTheme
        : ThemeData.dark().textTheme;

    final interTheme = GoogleFonts.interTextTheme(baseTheme).apply(
      bodyColor: textColor,
      displayColor: textColor,
    );

    final montserratTheme =
        GoogleFonts.montserratTextTheme(interTheme).apply(
      bodyColor: textColor,
      displayColor: textColor,
    );

    return interTheme.copyWith(
      // Judul utama: Montserrat Bold
      displayLarge: montserratTheme.displayLarge?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      displayMedium: montserratTheme.displayMedium?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      displaySmall: montserratTheme.displaySmall?.copyWith(
        fontWeight: FontWeight.w700,
      ),

      // Heading halaman: Montserrat Bold
      headlineLarge: montserratTheme.headlineLarge?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      headlineMedium: montserratTheme.headlineMedium?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      headlineSmall: montserratTheme.headlineSmall?.copyWith(
        fontWeight: FontWeight.w700,
      ),

      // Judul kartu dan bagian: Montserrat Bold
      titleLarge: montserratTheme.titleLarge?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      titleMedium: montserratTheme.titleMedium?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      titleSmall: montserratTheme.titleSmall?.copyWith(
        fontWeight: FontWeight.w700,
      ),

      // Teks utama: Inter lebih tebal
      bodyLarge: interTheme.bodyLarge?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      bodyMedium: interTheme.bodyMedium?.copyWith(
        fontWeight: FontWeight.w600,
      ),
      bodySmall: interTheme.bodySmall?.copyWith(
        fontWeight: FontWeight.w600,
      ),

      // Label dan tombol: Inter SemiBold/Bold
      labelLarge: interTheme.labelLarge?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      labelMedium: interTheme.labelMedium?.copyWith(
        fontWeight: FontWeight.w700,
      ),
      labelSmall: interTheme.labelSmall?.copyWith(
        fontWeight: FontWeight.w600,
      ),
    );
  }

  // Tema terang
  static ThemeData get lightTheme {
    final scheme = ColorScheme.fromSeed(
      seedColor: blue,
      brightness: Brightness.light,
      primary: navy,
      secondary: blue,
      surface: lightSurface,
      error: danger,
    ).copyWith(
      onSurface: lightText,
      onSurfaceVariant: lightMuted,
      outline: lightBorder,
      outlineVariant: lightBorder,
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
      appBarTheme: const AppBarTheme(
        backgroundColor: navy,
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
      ),
      dividerTheme: const DividerThemeData(
        color: lightBorder,
        thickness: 1,
      ),
    );
  }

  // Tema gelap
  static ThemeData get darkTheme {
    final scheme = ColorScheme.fromSeed(
      seedColor: darkBlue,
      brightness: Brightness.dark,
      primary: darkBlue,
      secondary: darkBlue,
      surface: darkSurface,
      error: const Color(0xFFFF7777),
    ).copyWith(
      onSurface: darkText,
      onSurfaceVariant: darkMuted,
      outline: darkBorder,
      outlineVariant: darkBorder,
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
      appBarTheme: const AppBarTheme(
        backgroundColor: darkSurface,
        foregroundColor: darkText,
        elevation: 0,
        scrolledUnderElevation: 0,
      ),
      dividerTheme: const DividerThemeData(
        color: darkBorder,
        thickness: 1,
      ),
    );
  }
}