import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/format/money_formatter.dart';
import '../../../core/widgets/state_views.dart';
import '../../barber_dashboard/data/barber_repository.dart';
import '../../booking/data/booking_repository.dart';

class BarberBookingsScreen extends ConsumerStatefulWidget {
  const BarberBookingsScreen({super.key});

  @override
  ConsumerState<BarberBookingsScreen> createState() =>
      _BarberBookingsScreenState();
}

class _BarberBookingsScreenState extends ConsumerState<BarberBookingsScreen> {
  late Future<List<BookingRecord>> _bookingsFuture;
  String? _banner;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() {
    setState(() {
      _bookingsFuture = ref.read(barberRepositoryProvider).fetchBookings();
    });
  }

  Future<void> _act(BookingRecord b, String action, String label) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('$label booking?'),
        content: Text('Apply "$label" to ${b.bookingRef} (${b.serviceName})?'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Back')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: Text(label)),
        ],
      ),
    );
    if (confirmed != true) return;

    try {
      await ref
          .read(barberRepositoryProvider)
          .performBookingAction(b.bookingRef, action);
      if (!mounted) return;
      setState(() => _banner = 'Updated ${b.bookingRef} ($label).');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _reschedule(BookingRecord b) async {
    final chairCtrl = TextEditingController(text: '${b.chairId}');
    final startsCtrl = TextEditingController(text: b.startsAtUtc);
    final reasonCtrl = TextEditingController();

    final submit = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('Reschedule ${b.bookingRef}'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: chairCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'Chair ID'),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: startsCtrl,
                decoration: const InputDecoration(
                  labelText: 'New start (UTC ISO-8601)',
                  hintText: '2027-01-15T14:00:00Z',
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: reasonCtrl,
                decoration:
                    const InputDecoration(labelText: 'Reason (optional)'),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Back')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Move slot')),
        ],
      ),
    );
    if (submit != true) return;

    try {
      await ref.read(barberRepositoryProvider).rescheduleBooking(
            b.bookingRef,
            chairId: int.tryParse(chairCtrl.text.trim()) ?? b.chairId,
            startsAtUtc: startsCtrl.text.trim(),
            reason:
                reasonCtrl.text.trim().isEmpty ? null : reasonCtrl.text.trim(),
          );
      if (!mounted) return;
      setState(
          () => _banner = 'Rescheduled ${b.bookingRef}; deposit carried over.');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _addManual() async {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final chairCtrl = TextEditingController();
    final serviceCtrl = TextEditingController();
    final startsCtrl = TextEditingController(
      text: DateTime.now()
          .toUtc()
          .add(const Duration(hours: 2))
          .toIso8601String(),
    );
    final notesCtrl = TextEditingController();
    var smsConsent = false;

    final submit = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Add manual booking'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: nameCtrl,
                  decoration: const InputDecoration(labelText: 'Client name'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration:
                      const InputDecoration(labelText: 'Phone (optional)'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: emailCtrl,
                  keyboardType: TextInputType.emailAddress,
                  decoration:
                      const InputDecoration(labelText: 'Email (optional)'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: chairCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Chair ID'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: serviceCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Service ID'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: startsCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Start (UTC ISO-8601)',
                  ),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: notesCtrl,
                  decoration:
                      const InputDecoration(labelText: 'Notes (optional)'),
                ),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: smsConsent,
                  onChanged: (v) =>
                      setDialogState(() => smsConsent = v ?? false),
                  title: const Text('Client consented to SMS reminders'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Cancel')),
            FilledButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Add booking')),
          ],
        ),
      ),
    );
    if (submit != true) return;

    try {
      final created =
          await ref.read(barberRepositoryProvider).createManualBooking(
                chairId: int.tryParse(chairCtrl.text.trim()) ?? 0,
                serviceId: int.tryParse(serviceCtrl.text.trim()) ?? 0,
                startsAtUtc: startsCtrl.text.trim(),
                clientName: nameCtrl.text.trim(),
                clientPhone: phoneCtrl.text.trim(),
                clientEmail: emailCtrl.text.trim(),
                notes: notesCtrl.text.trim(),
                smsConsentGiven: smsConsent,
              );
      if (!mounted) return;
      setState(() =>
          _banner = 'Manual booking ${created.bookingRef} added (no deposit).');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _undoNoShow(BookingRecord b) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Undo no-show?'),
        content: Text(
            'Reverse no-show on ${b.bookingRef} and cancel its pending 24h deposit transfer?'),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Back')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Undo No-Show')),
        ],
      ),
    );
    if (confirmed != true) return;

    try {
      await ref.read(barberRepositoryProvider).undoNoShow(b.bookingRef);
      if (!mounted) return;
      setState(() => _banner = 'No-show reversed for ${b.bookingRef}.');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Shop Bookings'),
        actions: [
          IconButton(
            tooltip: 'Add manual booking',
            onPressed: _addManual,
            icon: const Icon(Icons.add),
          ),
        ],
      ),
      body: Column(
        children: [
          if (_banner != null)
            Padding(
              padding: const EdgeInsets.all(16),
              child: SuccessBanner(message: _banner!),
            ),
          Expanded(
            child: FutureBuilder<List<BookingRecord>>(
              future: _bookingsFuture,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const LoadingStateView(label: 'Loading bookings…');
                }
                if (snapshot.hasError) {
                  return ErrorStateView(
                      message: snapshot.error.toString(), onRetry: _reload);
                }
                final items = snapshot.data ?? [];
                if (items.isEmpty) {
                  return const EmptyStateView(
                    icon: Icons.event_outlined,
                    title: 'No bookings yet',
                    message: 'New bookings will appear here automatically.',
                  );
                }

                return RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    itemBuilder: (context, idx) {
                      final b = items[idx];
                      final isBooked = b.status == 'booked';
                      final isActive = isBooked || b.status == 'confirmed';
                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('${b.serviceName} · ${b.bookingRef}',
                                  style:
                                      Theme.of(context).textTheme.titleMedium),
                              const SizedBox(height: 4),
                              Text('${b.localStartsAt} (${b.shopTimezone})'),
                              Text(
                                'Status: ${b.status} (${b.source}) · Deposit: ${MoneyFormatter.format(b.depositMinor, b.currencyCode)} (${b.depositStatus})'
                                '${b.rescheduleCount > 0 ? ' · Moved ${b.rescheduleCount}x' : ''}',
                              ),
                              if (b.status == 'no_show' &&
                                  b.noShowTransferDueAt != null) ...[
                                const SizedBox(height: 4),
                                Text(
                                    'Transfer held until: ${b.noShowTransferDueAt}'),
                              ],
                              if (b.status == 'no_show' && b.canUndoNoShow) ...[
                                const SizedBox(height: 10),
                                OutlinedButton(
                                  onPressed: () => _undoNoShow(b),
                                  child: const Text('Undo No-Show'),
                                ),
                              ],
                              if (isActive) ...[
                                const SizedBox(height: 10),
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 8,
                                  children: [
                                    if (isBooked)
                                      FilledButton.tonal(
                                        onPressed: () =>
                                            _act(b, 'confirm', 'Confirm'),
                                        child: const Text('Confirm'),
                                      ),
                                    OutlinedButton(
                                      onPressed: () => _reschedule(b),
                                      child: const Text('Reschedule'),
                                    ),
                                    FilledButton.tonal(
                                      onPressed: () =>
                                          _act(b, 'complete', 'Complete'),
                                      child: const Text('Complete'),
                                    ),
                                    OutlinedButton(
                                      onPressed: () =>
                                          _act(b, 'no-show', 'No-Show'),
                                      child: const Text('No-Show'),
                                    ),
                                    TextButton(
                                      onPressed: () =>
                                          _act(b, 'cancel', 'Cancel'),
                                      child: const Text('Cancel'),
                                    ),
                                  ],
                                ),
                              ],
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
