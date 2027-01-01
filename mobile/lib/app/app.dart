import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/theme/fade_tokens.dart';
import 'router.dart';

class BarberBookApp extends ConsumerWidget {
  const BarberBookApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = ref.watch(routerProvider);

    return MaterialApp.router(
      title: 'BarberBook',
      theme: FadeTheme.light(),
      darkTheme: FadeTheme.dark(),
      routerConfig: router,
    );
  }
}
