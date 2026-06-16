import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class AppTheme {
  // Colors based on Tailwind config
  static const Color background = Color(0xFFf8f9ff);
  static const Color onBackground = Color(0xFF0b1c30);
  static const Color primary = Color(0xFF4648d4);
  static const Color onPrimary = Color(0xFFffffff);
  static const Color primaryFixed = Color(0xFFe1e0ff);
  
  static const Color secondary = Color(0xFF6b38d4);
  static const Color onSecondary = Color(0xFFffffff);
  static const Color secondaryFixed = Color(0xFFe9ddff);
  
  static const Color tertiary = Color(0xFF006577);
  static const Color tertiaryFixed = Color(0xFFacedff);
  
  static const Color surfaceVariant = Color(0xFFd3e4fe);
  static const Color onSurfaceVariant = Color(0xFF464554);
  
  static const Color surfaceContainerLow = Color(0xFFeff4ff);
  static const Color surfaceContainer = Color(0xFFe5eeff);
  static const Color surfaceContainerLowest = Color(0xFFffffff);

  static const Color errorContainer = Color(0xFFffdad6);
  static const Color onErrorContainer = Color(0xFF93000a);
  static const Color danger = Color(0xFFba1a1a);
  static const Color onError = Color(0xFFffffff);

  // Status colors mapping from old theme
  static const Color success = Color(0xFF22c55e);
  static const Color warning = Color(0xFFf59e0b);
  static const Color info = Color(0xFF3b82f6);
  
  static const Color bgPrimary = background;
  static const Color bgSecondary = surfaceContainerLowest;
  static const Color bgCard = surfaceContainerLowest;
  
  static const Color textPrimary = onBackground;
  static const Color textSecondary = onSurfaceVariant;
  static const Color textMuted = Color(0xFF767586);
  
  static const Color border = Color(0xFFc7c4d7);

  static ThemeData get lightTheme {
    return ThemeData(
      useMaterial3: true,
      brightness: Brightness.light,
      scaffoldBackgroundColor: background,
      colorScheme: const ColorScheme.light(
        primary: primary,
        secondary: secondary,
        surface: surfaceContainerLowest,
        error: danger,
        onPrimary: onPrimary,
        onSecondary: onSecondary,
        onSurface: onBackground,
      ),
      textTheme: GoogleFonts.plusJakartaSansTextTheme().copyWith(
        displayLarge: const TextStyle(color: textPrimary, fontWeight: FontWeight.bold),
        displayMedium: const TextStyle(color: textPrimary, fontWeight: FontWeight.w700),
        displaySmall: const TextStyle(color: textPrimary, fontWeight: FontWeight.w600),
        bodyLarge: const TextStyle(color: textPrimary),
        bodyMedium: const TextStyle(color: textSecondary),
        bodySmall: const TextStyle(color: textMuted),
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: background,
        elevation: 0,
        centerTitle: true,
        iconTheme: IconThemeData(color: primary),
        titleTextStyle: TextStyle(
          color: primary,
          fontSize: 20,
          fontWeight: FontWeight.bold,
          fontFamily: 'Plus Jakarta Sans',
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: primary,
          foregroundColor: onPrimary,
          elevation: 0,
          padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 24),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          textStyle: const TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w600,
            fontFamily: 'Plus Jakarta Sans',
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: surfaceContainerLow,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: primary, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: danger),
        ),
        labelStyle: const TextStyle(color: textSecondary),
        hintStyle: const TextStyle(color: textMuted),
      ),
      cardTheme: CardThemeData(
        color: bgCard,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: border.withValues(alpha: 0.5)),
        ),
        margin: const EdgeInsets.symmetric(vertical: 8),
      ),
    );
  }
}
