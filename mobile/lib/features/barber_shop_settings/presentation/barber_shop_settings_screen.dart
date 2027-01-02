import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/widgets/state_views.dart';
import '../../barber_dashboard/data/barber_repository.dart';

class BarberShopSettingsScreen extends ConsumerStatefulWidget {
  const BarberShopSettingsScreen({super.key});

  @override
  ConsumerState<BarberShopSettingsScreen> createState() =>
      _BarberShopSettingsScreenState();
}

class _BarberShopSettingsScreenState
    extends ConsumerState<BarberShopSettingsScreen> {
  final _nameCtrl = TextEditingController();
  final _cityCtrl = TextEditingController();
  final _cutoffHoursCtrl = TextEditingController();
  final _bufferMinutesCtrl = TextEditingController(text: '0');
  final _minNoticeCtrl = TextEditingController(text: '0');
  final _maxAdvanceDaysCtrl = TextEditingController(text: '60');
  final _noShowGraceCtrl = TextEditingController(text: '10');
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
    _bufferMinutesCtrl.dispose();
    _minNoticeCtrl.dispose();
    _maxAdvanceDaysCtrl.dispose();
    _noShowGraceCtrl.dispose();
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
      _cutoffHoursCtrl.text =
          cutoffMinutes == null ? '' : (cutoffMinutes / 60).toString();
      _bufferMinutesCtrl.text = '${shop['buffer_minutes'] ?? 0}';
      _minNoticeCtrl.text = '${shop['min_notice_minutes'] ?? 0}';
      _maxAdvanceDaysCtrl.text = '${shop['max_advance_days'] ?? 60}';
      _noShowGraceCtrl.text = '${shop['no_show_grace_minutes'] ?? 10}';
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
      final cutoffMinutes = rawCutoff.isEmpty
          ? null
          : ((double.tryParse(rawCutoff) ?? 0) * 60).round();

      await ref.read(barberRepositoryProvider).updateShop({
        'name': _nameCtrl.text.trim(),
        'city': _cityCtrl.text.trim(),
        'free_cancellation_cutoff_minutes': cutoffMinutes,
        'buffer_minutes': int.tryParse(_bufferMinutesCtrl.text.trim()) ?? 0,
        'min_notice_minutes': int.tryParse(_minNoticeCtrl.text.trim()) ?? 0,
        'max_advance_days': int.tryParse(_maxAdvanceDaysCtrl.text.trim()) ?? 60,
        'no_show_grace_minutes':
            int.tryParse(_noShowGraceCtrl.text.trim()) ?? 10,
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
                      keyboardType:
                          const TextInputType.numberWithOptions(decimal: true),
                      decoration: const InputDecoration(
                        labelText:
                            'Free cancellation & reschedule cut-off (hours)',
                        helperText:
                            'Leave blank for free anytime. Enter 0 to keep deposits on client cancel.',
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _bufferMinutesCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: 'Clean-up buffer after service (minutes)',
                        helperText:
                            'Blocks chair time after each cut. Hidden from clients.',
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _minNoticeCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: 'Minimum booking notice (minutes)',
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _maxAdvanceDaysCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: 'Advance booking window (days)',
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _noShowGraceCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: 'No-show grace period (minutes)',
                        helperText:
                            'Barbers can mark no-show only after this delay.',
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
                              Text('Payouts & Subscription (Read-Only)',
                                  style:
                                      Theme.of(context).textTheme.titleMedium),
                              const SizedBox(height: 6),
                              Text(
                                  'Stripe onboarding: ${_stripeStatus!.onboardingStatus}'),
                              Text(
                                  'Payouts enabled: ${_stripeStatus!.payoutsEnabled ? 'Yes' : 'No'}'),
                              Text(
                                  'Subscription plan: ${_stripeStatus!.subscriptionPlanType} (${_stripeStatus!.subscriptionActive ? 'active' : 'inactive'})'),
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
