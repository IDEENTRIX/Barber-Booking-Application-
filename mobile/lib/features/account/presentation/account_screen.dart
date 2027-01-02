import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/widgets/fade_components.dart';
import '../../../core/widgets/state_views.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../auth/presentation/sign_out_action.dart';

class AccountScreen extends ConsumerStatefulWidget {
  const AccountScreen({super.key});

  @override
  ConsumerState<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends ConsumerState<AccountScreen> {
  String? _statusMessage;
  String? _error;
  bool _busy = false;

  Future<void> _toggleSms(bool value) async {
    setState(() {
      _busy = true;
      _error = null;
      _statusMessage = null;
    });
    try {
      await ref
          .read(authControllerProvider.notifier)
          .updateProfile(smsOptIn: value);
      if (!mounted) return;
      setState(() => _statusMessage =
          value ? 'SMS reminders enabled.' : 'SMS reminders paused.');
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _confirmDeleteAccount() async {
    final passwordCtrl = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Delete account'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text(
                'This anonymizes your profile and signs you out permanently.'),
            const SizedBox(height: 12),
            TextField(
              controller: passwordCtrl,
              obscureText: true,
              decoration: const InputDecoration(labelText: 'Confirm password'),
            ),
          ],
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Cancel')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Delete')),
        ],
      ),
    );

    final password = passwordCtrl.text;
    passwordCtrl.dispose();

    if (confirmed != true || password.isEmpty) return;

    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authControllerProvider.notifier).deleteAccount(password);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final userAsync = ref.watch(authControllerProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Account')),
      body: userAsync.when(
        loading: () => const LoadingStateView(label: 'Loading account…'),
        error: (err, _) => ErrorStateView(message: err.toString()),
        data: (user) {
          if (user == null) {
            return const EmptyStateView(
              icon: Icons.person_outline,
              title: 'Not signed in',
              message: 'Sign in to manage your account.',
            );
          }

          return ListView(
            padding: const EdgeInsets.all(20),
            children: [
              if (_statusMessage != null) ...[
                SuccessBanner(message: _statusMessage!),
                const SizedBox(height: 12),
              ],
              if (_error != null) ...[
                ErrorStateView(message: _error!),
                const SizedBox(height: 12),
              ],
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(user.name),
                subtitle:
                    Text('${user.email}\n${user.phoneE164 ?? 'No phone'}'),
                isThreeLine: true,
              ),
              const Divider(),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('SMS booking reminders'),
                subtitle:
                    const Text('Receive confirmation and reminder texts.'),
                value: user.smsOptIn,
                onChanged: _busy ? null : _toggleSms,
              ),
              const SizedBox(height: 16),
              FadeButton(
                label: 'Payments & Deposits',
                variant: FadeButtonVariant.secondary,
                fullWidth: true,
                onPressed: () => context.push('/payments'),
              ),
              const SizedBox(height: 12),
              FadeButton(
                label: 'Sign out',
                variant: FadeButtonVariant.secondary,
                fullWidth: true,
                onPressed: _busy ? null : () => confirmAndSignOut(context, ref),
              ),
              const SizedBox(height: 12),
              TextButton.icon(
                onPressed: _busy ? null : _confirmDeleteAccount,
                icon: Icon(Icons.delete_outline,
                    color: Theme.of(context).colorScheme.error),
                label: Text(
                  'Delete account',
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
