import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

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

  Future<void> _cancel(BookingRecord booking) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Cancel booking?'),
        content: Text('Cancel ${booking.serviceName} (${booking.bookingRef})? Eligible deposits are refunded automatically.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Keep')),
          FilledButton(onPressed: () => Navigator.pop(context, true), child: const Text('Cancel booking')),
        ],
      ),
    );
    if (ok != true) return;

    try {
      await ref.read(bookingRepositoryProvider).cancelBooking(booking.bookingRef);
      if (!mounted) return;
      setState(() => _banner = 'Cancelled ${booking.bookingRef}. Refund queued if a deposit was paid.');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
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
                  return ErrorStateView(message: snapshot.error.toString(), onRetry: _reload);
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
                      final canCancel = b.status == 'pending_payment' || b.status == 'booked' || b.status == 'confirmed';
                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('${b.serviceName} · ${b.bookingRef}', style: Theme.of(context).textTheme.titleMedium),
                              const SizedBox(height: 4),
                              Text('${b.localStartsAt} (${b.shopTimezone})'),
                              Text(
                                'Status: ${b.status} · Deposit: ${MoneyFormatter.format(b.depositMinor, b.currencyCode)} (${b.depositStatus})',
                              ),
                              if (canCancel) ...[
                                const SizedBox(height: 8),
                                OutlinedButton(
                                  onPressed: () => _cancel(b),
                                  child: const Text('Cancel booking'),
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
