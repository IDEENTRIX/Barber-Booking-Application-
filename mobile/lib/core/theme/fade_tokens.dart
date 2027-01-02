import 'package:flutter/material.dart';

/// Shared design tokens for "The Fade" (Direction A).
/// Mirrors `/design/tokens.json` and `/backend/public/css/fade-tokens.css`.
/// Do not hardcode hex colors, radii, or font sizes directly inside screens.
@immutable
class FadeColors extends ThemeExtension<FadeColors> {
  const FadeColors({
    required this.bg,
    required this.surface,
    required this.surfaceSubtle,
    required this.ink,
    required this.inkMuted,
    required this.border,
    required this.borderStrong,
    required this.primary,
    required this.onPrimary,
    required this.danger,
    required this.onDanger,
    required this.dangerSurface,
    required this.openSlot,
    required this.onOpenSlot,
    required this.bookedSlot,
    required this.onBookedSlot,
  });

  final Color bg;
  final Color surface;
  final Color surfaceSubtle;
  final Color ink;
  final Color inkMuted;
  final Color border;
  final Color borderStrong;
  final Color primary;
  final Color onPrimary;
  final Color danger;
  final Color onDanger;
  final Color dangerSurface;
  final Color openSlot;
  final Color onOpenSlot;
  final Color bookedSlot;
  final Color onBookedSlot;

  static const light = FadeColors(
    bg: Color(0xFFF4F6F5),
    surface: Color(0xFFFFFFFF),
    surfaceSubtle: Color(0xFFEBF0EE),
    ink: Color(0xFF14212B),
    inkMuted: Color(0xFF465661),
    border: Color(0xFFC9D4D0),
    borderStrong: Color(0xFF14212B),
    primary: Color(0xFF0B5FA5),
    onPrimary: Color(0xFFFFFFFF),
    danger: Color(0xFF7A1F2B),
    onDanger: Color(0xFFFFFFFF),
    dangerSurface: Color(0xFFF6E9EB),
    openSlot: Color(0xFFCFE6DC),
    onOpenSlot: Color(0xFF14212B),
    bookedSlot: Color(0xFF14212B),
    onBookedSlot: Color(0xFFF4F6F5),
  );

  static const dark = FadeColors(
    bg: Color(0xFF0F1820),
    surface: Color(0xFF16232E),
    surfaceSubtle: Color(0xFF1E2F3D),
    ink: Color(0xFFE8EFEC),
    inkMuted: Color(0xFF9FB0B8),
    border: Color(0xFF2D4252),
    borderStrong: Color(0xFF7FA49C),
    primary: Color(0xFF5CA8E6),
    onPrimary: Color(0xFF0A131A),
    danger: Color(0xFFA83242),
    onDanger: Color(0xFFF9ECEE),
    dangerSurface: Color(0xFF33171D),
    openSlot: Color(0xFF7FBFA8),
    onOpenSlot: Color(0xFF0A131A),
    bookedSlot: Color(0xFF0A131A),
    onBookedSlot: Color(0xFFE8EFEC),
  );

  @override
  FadeColors copyWith({
    Color? bg,
    Color? surface,
    Color? surfaceSubtle,
    Color? ink,
    Color? inkMuted,
    Color? border,
    Color? borderStrong,
    Color? primary,
    Color? onPrimary,
    Color? danger,
    Color? onDanger,
    Color? dangerSurface,
    Color? openSlot,
    Color? onOpenSlot,
    Color? bookedSlot,
    Color? onBookedSlot,
  }) =>
      FadeColors(
        bg: bg ?? this.bg,
        surface: surface ?? this.surface,
        surfaceSubtle: surfaceSubtle ?? this.surfaceSubtle,
        ink: ink ?? this.ink,
        inkMuted: inkMuted ?? this.inkMuted,
        border: border ?? this.border,
        borderStrong: borderStrong ?? this.borderStrong,
        primary: primary ?? this.primary,
        onPrimary: onPrimary ?? this.onPrimary,
        danger: danger ?? this.danger,
        onDanger: onDanger ?? this.onDanger,
        dangerSurface: dangerSurface ?? this.dangerSurface,
        openSlot: openSlot ?? this.openSlot,
        onOpenSlot: onOpenSlot ?? this.onOpenSlot,
        bookedSlot: bookedSlot ?? this.bookedSlot,
        onBookedSlot: onBookedSlot ?? this.onBookedSlot,
      );

  @override
  FadeColors lerp(ThemeExtension<FadeColors>? other, double t) {
    if (other is! FadeColors) return this;
    return FadeColors(
      bg: Color.lerp(bg, other.bg, t)!,
      surface: Color.lerp(surface, other.surface, t)!,
      surfaceSubtle: Color.lerp(surfaceSubtle, other.surfaceSubtle, t)!,
      ink: Color.lerp(ink, other.ink, t)!,
      inkMuted: Color.lerp(inkMuted, other.inkMuted, t)!,
      border: Color.lerp(border, other.border, t)!,
      borderStrong: Color.lerp(borderStrong, other.borderStrong, t)!,
      primary: Color.lerp(primary, other.primary, t)!,
      onPrimary: Color.lerp(onPrimary, other.onPrimary, t)!,
      danger: Color.lerp(danger, other.danger, t)!,
      onDanger: Color.lerp(onDanger, other.onDanger, t)!,
      dangerSurface: Color.lerp(dangerSurface, other.dangerSurface, t)!,
      openSlot: Color.lerp(openSlot, other.openSlot, t)!,
      onOpenSlot: Color.lerp(onOpenSlot, other.onOpenSlot, t)!,
      bookedSlot: Color.lerp(bookedSlot, other.bookedSlot, t)!,
      onBookedSlot: Color.lerp(onBookedSlot, other.onBookedSlot, t)!,
    );
  }
}

class FadeSpacing {
  static const double xxs = 2;
  static const double xs = 4;
  static const double sm = 8;
  static const double md = 12;
  static const double lg = 16;
  static const double xl = 24;
  static const double xxl = 32;
  static const double xxxl = 48;
  static const double touchMin = 48;
}

class FadeRadius {
  static const BorderRadius none = BorderRadius.zero;
  static const BorderRadius xs = BorderRadius.all(Radius.circular(2));
  static const BorderRadius sm = BorderRadius.all(Radius.circular(3));
  static const BorderRadius md = BorderRadius.all(Radius.circular(4));
}

class FadeMotion {
  static const Duration stripEntrance = Duration(milliseconds: 620);
  static const Duration snap = Duration(milliseconds: 180);
  static const Duration standard = Duration(milliseconds: 160);
  static const Curve curve = Curves.easeOutCubic;
}

class FadeTypography {
  /// Licensed SIL OFL font families. Register in `pubspec.yaml` when wiring real builds.
  static const String displayFamily = 'Big Shoulders Display';
  static const String bodyFamily = 'Instrument Sans';

  static TextStyle heroTime(Color color) => TextStyle(
        fontFamily: displayFamily,
        fontSize: 56,
        height: 0.94,
        fontWeight: FontWeight.w800,
        color: color,
        fontFeatures: const [FontFeature.tabularFigures()],
      );

  static TextStyle displayLg(Color color) => TextStyle(
        fontFamily: displayFamily,
        fontSize: 32,
        height: 1.0,
        fontWeight: FontWeight.w700,
        color: color,
        fontFeatures: const [FontFeature.tabularFigures()],
      );

  static TextStyle price(Color color) => TextStyle(
        fontFamily: displayFamily,
        fontSize: 28,
        height: 1.0,
        fontWeight: FontWeight.w700,
        color: color,
        fontFeatures: const [FontFeature.tabularFigures()],
      );
}

class FadeTheme {
  static ThemeData light() => _build(FadeColors.light, Brightness.light);
  static ThemeData dark() => _build(FadeColors.dark, Brightness.dark);

  static ThemeData _build(FadeColors c, Brightness brightness) {
    final scheme = ColorScheme(
      brightness: brightness,
      primary: c.primary,
      onPrimary: c.onPrimary,
      secondary: c.openSlot,
      onSecondary: c.onOpenSlot,
      error: c.danger,
      onError: c.onDanger,
      surface: c.surface,
      onSurface: c.ink,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      colorScheme: scheme,
      scaffoldBackgroundColor: c.bg,
      fontFamily: FadeTypography.bodyFamily,
      extensions: [c],
      appBarTheme: AppBarTheme(
        backgroundColor: c.bg,
        foregroundColor: c.ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        shape: Border(bottom: BorderSide(color: c.border)),
      ),
      dividerTheme: DividerThemeData(color: c.border, thickness: 1, space: 1),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: c.surface,
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: FadeRadius.sm,
          borderSide: BorderSide(color: c.border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: FadeRadius.sm,
          borderSide: BorderSide(color: c.border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: FadeRadius.sm,
          borderSide: BorderSide(color: c.primary, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: FadeRadius.sm,
          borderSide: BorderSide(color: c.danger, width: 1.5),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          minimumSize: const Size(48, FadeSpacing.touchMin),
          backgroundColor: c.primary,
          foregroundColor: c.onPrimary,
          elevation: 0,
          shape: const RoundedRectangleBorder(borderRadius: FadeRadius.sm),
        ),
      ),
      cardTheme: CardThemeData(
        color: c.surface,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: FadeRadius.sm,
          side: BorderSide(color: c.border),
        ),
      ),
    );
  }
}

extension FadeThemeContext on BuildContext {
  FadeColors get fade =>
      Theme.of(this).extension<FadeColors>() ?? FadeColors.light;
}
