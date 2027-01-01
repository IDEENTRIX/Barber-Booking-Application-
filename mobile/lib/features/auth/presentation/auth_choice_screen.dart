import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/fade_tokens.dart';
import '../../../core/widgets/fade_components.dart';

/// Shown when a returning member reopens the app while signed out:
/// presents two clear options — Sign In or Create New Account.
class AuthChoiceScreen extends StatelessWidget {
  const AuthChoiceScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final c = context.fade;

    return Scaffold(
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(FadeSpacing.xl),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Spacer(),
              Container(
                height: 10,
                decoration: BoxDecoration(
                  borderRadius: FadeRadius.xs,
                  gradient: LinearGradient(
                    colors: [c.bookedSlot, c.inkMuted, c.openSlot],
                    stops: const [0.0, 0.45, 1.0],
                  ),
                ),
              ),
              const SizedBox(height: FadeSpacing.xl),
              Text(
                'BARBERBOOK',
                style: FadeTypography.displayLg(c.ink).copyWith(fontSize: 44),
              ),
              const SizedBox(height: FadeSpacing.sm),
              Text(
                'Welcome back. Sign in to your account or create a new one.',
                style: TextStyle(fontSize: 15, color: c.inkMuted),
              ),
              const Spacer(),
              FadeButton(
                label: 'Sign in',
                fullWidth: true,
                onPressed: () => context.push('/login'),
              ),
              const SizedBox(height: FadeSpacing.md),
              FadeButton(
                label: 'Create new account',
                variant: FadeButtonVariant.secondary,
                fullWidth: true,
                onPressed: () => context.push('/register'),
              ),
              const SizedBox(height: FadeSpacing.lg),
            ],
          ),
        ),
      ),
    );
  }
}
