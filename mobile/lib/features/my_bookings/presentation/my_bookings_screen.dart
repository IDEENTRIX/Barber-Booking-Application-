import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_stripe/flutter_stripe.dart' hide Card;

import '../../../core/config/app_config.dart';
import '../../../core/format/money_formatter.dart';
import '../../../core/widgets/state_views.dart';
import '../../booking/data/booking_repository.dart';

class MyBookingsScreen extends ConsumerStatefulWidget {
  const MyBookingsScreen({super.key});

  @override
  ConsumerState<MyBookingsScreen> createState() => _MyBookingsScreenState();
}

class _MyBookingsScreenState extends ConsumerState<MyBookingsScreen> {
  late Future<List<BookingRecord>> _bookingsFuture;
  String? _banner;
  String? _payingRef;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() {
    setState(() {
      _bookingsFuture = ref.read(bookingRepositoryProvider).fetchMyBookings();
    });
  }

  Future<void> _resumePayment(BookingRecord booking) async {
    if (_payingRef != null) return;
    setState(() => _payingRef = booking.bookingRef);
    try {
      final clientSecret = await ref
          .read(bookingRepositoryProvider)
          .createPaymentIntentClientSecret(booking.bookingRef);
      await Stripe.instance.initPaymentSheet(
        paymentSheetParameters: SetupPaymentSheetParameters(
          merchantDisplayName: AppConfig.merchantDisplayName,
          paymentIntentClientSecret: clientSecret,
        ),
      );
      await Stripe.instance.presentPaymentSheet();
      if (!mounted) return;
      setState(
        () => _banner =
            'Payment submitted for ${booking.bookingRef}. Status updates once verified.',
      );
      _reload();
    } on StripeException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content:
              Text(e.error.localizedMessage ?? 'Payment cancelled or failed.'),
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _payingRef = null);
    }
  }

  Future<void> _cancel(BookingRecord booking) async {
    final willKeepDeposit = booking.depositMinor > 0 &&
        booking.depositStatus == 'paid' &&
        !booking.isWithinFreeCancellation;
    final body = willKeepDeposit
        ? 'The free cancellation cut-off has passed. Cancelling ${booking.serviceName} (${booking.bookingRef}) will keep your deposit of ${MoneyFormatter.format(booking.depositMinor, booking.currencyCode)}.'
        : 'Cancel ${booking.serviceName} (${booking.bookingRef})? Eligible deposits are refunded automatically.';

    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(
            willKeepDeposit ? 'Cancel (deposit kept)?' : 'Cancel booking?'),
        content: Text(body),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Keep')),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: Text(willKeepDeposit
                ? 'Cancel & forfeit deposit'
                : 'Cancel booking'),
          ),
        ],
      ),
    );
    if (ok != true) return;

    try {
      await ref
          .read(bookingRepositoryProvider)
          .cancelBooking(booking.bookingRef);
      if (!mounted) return;
      setState(() => _banner = willKeepDeposit
          ? 'Cancelled ${booking.bookingRef}. Deposit kept per booking policy.'
          : 'Cancelled ${booking.bookingRef}. Refund queued if a deposit was paid.');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _reschedule(BookingRecord booking) async {
    final chairCtrl = TextEditingController(text: '${booking.chairId}');
    final startsCtrl = TextEditingController(text: booking.startsAtUtc);
    final reasonCtrl = TextEditingController();

    final submit = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Reschedule booking'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Your deposit carries over with no second charge.'),
              const SizedBox(height: 12),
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
              child: const Text('Cancel')),
          FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Move slot')),
        ],
      ),
    );
    if (submit != true) return;

    final chairId = int.tryParse(chairCtrl.text.trim()) ?? booking.chairId;
    final startsAt = startsCtrl.text.trim();
    final reason = reasonCtrl.text.trim();

    try {
      await ref.read(bookingRepositoryProvider).rescheduleBooking(
            booking.bookingRef,
            chairId: chairId,
            startsAtUtc: startsAt,
            reason: reason.isEmpty ? null : reason,
          );
      if (!mounted) return;
      setState(() =>
          _banner = 'Rescheduled ${booking.bookingRef}. Deposit carried over.');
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
      appBar: AppBar(title: const Text('My bookings')),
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
                    icon: Icons.event_available_outlined,
                    title: 'No bookings yet',
                    message: 'Find a barbershop to book your next cut.',
                  );
                }

                return RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    itemBuilder: (context, idx) {
                      final b = items[idx];
                      final canCancel = b.status == 'pending_payment' ||
                          b.status == 'booked' ||
                          b.status == 'confirmed';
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
                                'Status: ${b.status} · Deposit: ${MoneyFormatter.format(b.depositMinor, b.currencyCode)} (${b.depositStatus})'
                                '${b.rescheduleCount > 0 ? ' · Moved ${b.rescheduleCount}x' : ''}',
                              ),
                              if (canCancel) ...[
                                const SizedBox(height: 4),
                                Text(
                                  b.cancellationCutoffMinutesSnapshot == null
                                      ? 'Policy: Free cancel & reschedule anytime before start.'
                                      : b.cancellationCutoffMinutesSnapshot == 0
                                          ? 'Policy: Non-refundable deposit on client cancel; client rescheduling disabled.'
                                          : b.isWithinFreeCancellation
                                              ? 'Free cancel & reschedule until ${b.freeCancellationUntilUtc}'
                                              : 'Cut-off passed (${b.freeCancellationUntilUtc}): rescheduling closed, cancelling keeps deposit.',
                                  style: Theme.of(context).textTheme.bodySmall,
                                ),
                                const SizedBox(height: 8),
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 8,
                                  children: [
                                    if (b.status == 'pending_payment' &&
                                        b.depositMinor > 0)
                                      FilledButton(
                                        onPressed: _payingRef != null
                                            ? null
                                            : () => _resumePayment(b),
                                        child: Text(
                                          _payingRef == b.bookingRef
                                              ? 'Opening payment…'
                                              : 'Pay ${MoneyFormatter.format(b.depositMinor, b.currencyCode)} deposit',
                                        ),
                                      ),
                                    if (b.canClientReschedule)
                                      FilledButton.tonal(
                                        onPressed: () => _reschedule(b),
                                        child: const Text('Reschedule'),
                                      ),
                                    OutlinedButton(
                                      onPressed: () => _cancel(b),
                                      child: Text(
                                        b.isWithinFreeCancellation ||
                                                b.depositStatus != 'paid'
                                            ? 'Cancel booking'
                                            : 'Cancel (deposit kept)',
                                      ),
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
