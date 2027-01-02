import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_stripe/flutter_stripe.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';

import '../../../core/config/app_config.dart';
import '../../../core/format/money_formatter.dart';
import '../../../core/widgets/state_views.dart';
import '../../discovery/data/discovery_repository.dart';
import '../../discovery/models/shop_models.dart';
import '../data/booking_repository.dart';

class BookingWizardScreen extends ConsumerStatefulWidget {
  const BookingWizardScreen({
    super.key,
    required this.shop,
    required this.service,
  });

  final ShopSummary shop;
  final ShopServiceItem service;

  @override
  ConsumerState<BookingWizardScreen> createState() =>
      _BookingWizardScreenState();
}

class _BookingWizardScreenState extends ConsumerState<BookingWizardScreen> {
  DateTime _selectedDate = DateTime.now().add(const Duration(days: 1));
  AvailableSlot? _selectedSlot;
  final _notesCtrl = TextEditingController();
  bool _submitting = false;
  String? _error;
  String? _success;

  @override
  void dispose() {
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 60)),
    );
    if (picked == null) return;
    setState(() {
      _selectedDate = picked;
      _selectedSlot = null;
    });
  }

  Future<void> _bookAndPayDeposit() async {
    final slot = _selectedSlot;
    if (slot == null) return;

    setState(() {
      _submitting = true;
      _error = null;
      _success = null;
    });

    try {
      final repo = ref.read(bookingRepositoryProvider);
      final booking = await repo.createHold(
        shopId: widget.shop.id,
        chairId: slot.chairId,
        serviceId: widget.service.id,
        startsAtUtc: slot.startsAtUtc,
        notes: _notesCtrl.text,
      );

      if (widget.service.depositMinor > 0) {
        final clientSecret =
            await repo.createPaymentIntentClientSecret(booking.bookingRef);

        await Stripe.instance.initPaymentSheet(
          paymentSheetParameters: SetupPaymentSheetParameters(
            merchantDisplayName: AppConfig.merchantDisplayName,
            paymentIntentClientSecret: clientSecret,
          ),
        );
        await Stripe.instance.presentPaymentSheet();
      }

      if (!mounted) return;
      // Never flip payment state client-side; webhook is authoritative.
      setState(() {
        _success = 'Deposit submitted for ${booking.bookingRef}. '
            'Your booking will update once confirmed by our server.';
      });
    } on StripeException catch (e) {
      if (!mounted) return;
      setState(() =>
          _error = e.error.localizedMessage ?? 'Payment cancelled or failed.');
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = e.toString());
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final dateParam = DateFormat('yyyy-MM-dd').format(_selectedDate);
    final slotsFuture = ref.read(discoveryRepositoryProvider).fetchAvailability(
          slug: widget.shop.slug,
          serviceId: widget.service.id,
          date: dateParam,
        );

    return Scaffold(
      appBar: AppBar(title: Text('Book ${widget.service.name}')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            '${widget.shop.name} · ${widget.service.durationMinutes} min · '
            'Deposit ${MoneyFormatter.format(widget.service.depositMinor, widget.service.currencyCode)}',
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _pickDate,
            icon: const Icon(Icons.calendar_today_outlined),
            label: Text('Day: $dateParam'),
          ),
          const SizedBox(height: 16),
          if (_success != null) ...[
            SuccessBanner(message: _success!),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: () => context.go('/bookings'),
              child: const Text('View my bookings'),
            ),
          ] else ...[
            if (_error != null) ...[
              ErrorStateView(message: _error!),
              const SizedBox(height: 12),
            ],
            Text('Open slots', style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            FutureBuilder<List<AvailableSlot>>(
              future: slotsFuture,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const LoadingStateView(label: 'Checking open slots…');
                }
                if (snapshot.hasError) {
                  return ErrorStateView(message: snapshot.error.toString());
                }
                final slots = snapshot.data ?? [];
                if (slots.isEmpty) {
                  return const EmptyStateView(
                    icon: Icons.event_busy_outlined,
                    title: 'No open slots on this day',
                    message: 'Try picking another date.',
                  );
                }

                return Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: slots.map((slot) {
                    final selected =
                        _selectedSlot?.startsAtUtc == slot.startsAtUtc &&
                            _selectedSlot?.chairId == slot.chairId;
                    final label =
                        '${slot.localStartsAt.substring(11, 16)} (${slot.chairName})';
                    return ChoiceChip(
                      label: Text(label),
                      selected: selected,
                      onSelected: (_) => setState(() => _selectedSlot = slot),
                    );
                  }).toList(),
                );
              },
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _notesCtrl,
              maxLines: 2,
              decoration: const InputDecoration(
                  labelText: 'Notes for your barber (optional)'),
            ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: (_selectedSlot == null || _submitting)
                  ? null
                  : _bookAndPayDeposit,
              child: _submitting
                  ? const CircularProgressIndicator(strokeWidth: 2)
                  : Text(
                      widget.service.depositMinor > 0
                          ? 'Hold slot & pay ${MoneyFormatter.format(widget.service.depositMinor, widget.service.currencyCode)} deposit'
                          : 'Hold slot',
                    ),
            ),
          ],
        ],
      ),
    );
  }
}
