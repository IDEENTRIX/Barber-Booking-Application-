import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/widgets/fade_components.dart';
import 'auth_controller.dart';

/// Shared confirmation dialog + guard-safe sign-out action for Client & Barber screens.
/// Always routes back to the 2-option `/welcome` (Sign In / Create New Account) chooser.
Future<void> confirmAndSignOut(BuildContext context, WidgetRef ref) async {
  final confirmed = await showFadeConfirmDialog(
    context,
    title: 'Sign out?',
    body:
        'You will be signed out of BarberBook on this device. You can sign back in anytime.',
    confirmLabel: 'Sign out',
    cancelLabel: 'Stay signed in',
    destructive: true,
  );
  if (!confirmed) return;

  await ref.read(authControllerProvider.notifier).logout();
  if (context.mounted) {
    context.go('/welcome');
  }
}
