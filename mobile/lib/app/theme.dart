import 'package:flutter/material.dart';

import '../core/theme/fade_tokens.dart';

/// Delegates directly to "The Fade" shared tokens (`FadeTheme`).
class AppTheme {
  const AppTheme._();

  static ThemeData light() => FadeTheme.light();

  static ThemeData dark() => FadeTheme.dark();
}
