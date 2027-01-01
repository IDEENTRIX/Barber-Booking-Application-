import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/widgets/state_views.dart';
import '../../barber_dashboard/data/barber_repository.dart';

class BarberShopSettingsScreen extends ConsumerStatefulWidget {
  const BarberShopSettingsScreen({super.key});

  @override
  ConsumerState<BarberShopSettingsScreen> createState() => _BarberShopSettingsScreenState();
}

class _BarberShopSettingsScreenState extends ConsumerState<BarberShopSettingsScreen> {
  final _nameCtrl = TextEditingController();
  final _cityCtrl = TextEditingController();
  final _cutoffHoursCtrl = TextEditingController();
  bool _isPublished = false;
  bool _loading = true;
  bool _saving = false;
  String? _error;
  String? _success;
  BarberStripeStatus? _stripeStatus;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _cityCtrl.dispose();
    _cutoffHoursCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final repo = ref.read(barberRepositoryProvider);
      final shop = await repo.fetchShop();
      final stripe = await repo.fetchStripeStatus();
      if (!mounted) return;
      _nameCtrl.text = (shop['name'] as String?) ?? '';
      _cityCtrl.text = (shop['city'] as String?) ?? '';
      final cutoffMinutes = shop['free_cancellation_cutoff_minutes'] as int?;
      _cutoffHoursCtrl.text = cutoffMinutes == null ? '' : (cutoffMinutes / 60).toString();
      _isPublished = (shop['is_published'] as bool?) ?? false;
      _stripeStatus = stripe;
    } catch (e) {
      if (!mounted) return;
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save() async {
    setState(() {
      _saving = true;
      _error = null;
      _success = null;
    });
    try {
      final rawCutoff = _cutoffHoursCtrl.text.trim();
      final cutoffMinutes = rawCutoff.isEmpty ? null : ((double.tryParse(rawCutoff) ?? 0) * 60).round();

      await ref.read(barberRepositoryProvider).updateShop({
        'name': _nameCtrl.text.trim(),
        'city': _cityCtrl.text.trim(),
        'free_cancellation_cutoff_minutes': cutoffMinutes,
        'is_published': _isPublished,
      });
      if (!mounted) return;
      setState(() => _success = 'Shop settings saved.');
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Shop Settings')),
      body: _loading
          ? const LoadingStateView(label: 'Loading shop settings…')
          : _error != null && _stripeStatus == null
              ? ErrorStateView(message: _error!, onRetry: _load)
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    if (_success != null) ...[
                      SuccessBanner(message: _success!),
                      const SizedBox(height: 12),
                    ],
                    if (_error != null) ...[
                      ErrorStateView(message: _error!),
                      const SizedBox(height: 12),
                    ],
                    TextField(
                      controller: _nameCtrl,
                      decoration: const InputDecoration(labelText: 'Shop name'),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _cityCtrl,
                      decoration: const InputDecoration(labelText: 'City'),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _cutoffHoursCtrl,
                      keyboardType: const TextInputType.numberWithOptions(decimal: true),
                      decoration: const InputDecoration(
                        labelText: 'Free cancellation & reschedule cut-off (hours)',
                        helperText: 'Leave blank for free anytime. Enter 0 to keep deposits on client cancel.',
                      ),
                    ),
                    const SizedBox(height: 8),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      title: const Text('Published in search'),
                      value: _isPublished,
                      onChanged: (v) => setState(() => _isPublished = v),
                    ),
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed: _saving ? null : _save,
                      child: const Text('Save settings'),
                    ),
                    const SizedBox(height: 24),
                    if (_stripeStatus != null)
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Payouts & Subscription (Read-Only)', style: Theme.of(context).textTheme.titleMedium),
                              const SizedBox(height: 6),
                              Text('Stripe onboarding: ${_stripeStatus!.onboardingStatus}'),
                              Text('Payouts enabled: ${_stripeStatus!.payoutsEnabled ? 'Yes' : 'No'}'),
                              Text('Subscription plan: ${_stripeStatus!.subscriptionPlanType} (${_stripeStatus!.subscriptionActive ? 'active' : 'inactive'})'),
                              const SizedBox(height: 8),
                              const Text(
                                'Subscriptions and Stripe onboarding are managed on the web dashboard only (/barber).',
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ),
    );
  }
}
