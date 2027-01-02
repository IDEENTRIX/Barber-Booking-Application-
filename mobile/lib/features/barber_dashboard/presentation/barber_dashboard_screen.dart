import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/format/money_formatter.dart';
import '../../../core/widgets/fade_components.dart';
import '../../../core/widgets/state_views.dart';
import '../../auth/presentation/sign_out_action.dart';
import '../../booking/data/booking_repository.dart';
import '../data/barber_repository.dart';

class BarberDashboardScreen extends ConsumerStatefulWidget {
  const BarberDashboardScreen({super.key});

  @override
  ConsumerState<BarberDashboardScreen> createState() =>
      _BarberDashboardScreenState();
}

class _BarberDashboardScreenState extends ConsumerState<BarberDashboardScreen> {
  late Future<List<BookingRecord>> _bookingsFuture;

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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Barber Dashboard'),
        actions: [
          IconButton(
            tooltip: 'Shop settings',
            onPressed: () => context.push('/barber/settings'),
            icon: const Icon(Icons.settings_outlined),
          ),
          IconButton(
            tooltip: 'Account',
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            onPressed: () => context.push('/account'),
            icon: const Icon(Icons.person_outline),
          ),
          IconButton(
            tooltip: 'Sign out',
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            onPressed: () => confirmAndSignOut(context, ref),
            icon: const Icon(Icons.logout),
          ),
        ],
      ),
      body: FutureBuilder<List<BookingRecord>>(
        future: _bookingsFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const LoadingStateView(label: 'Loading shop summary…');
          }
          if (snapshot.hasError) {
            return ErrorStateView(
                message: snapshot.error.toString(), onRetry: _reload);
          }

          final bookings = snapshot.data ?? [];
          final upcoming = bookings
              .where((b) => b.status == 'booked' || b.status == 'confirmed')
              .toList();
          final completedRev = bookings
              .where((b) => b.status == 'completed')
              .fold<int>(0, (sum, b) => sum + b.priceMinor);
          final heldDeposits = bookings
              .where((b) => b.depositStatus == 'paid')
              .fold<int>(0, (sum, b) => sum + b.depositMinor);
          final keptDeposits = bookings
              .where((b) => b.depositStatus == 'kept')
              .fold<int>(0, (sum, b) => sum + b.depositMinor);
          final currency =
              bookings.isNotEmpty ? bookings.first.currencyCode : 'USD';

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Wrap(
                  spacing: 12,
                  runSpacing: 12,
                  children: [
                    _StatCard(label: 'Upcoming', value: '${upcoming.length}'),
                    _StatCard(
                        label: 'Completed Revenue',
                        value: MoneyFormatter.format(completedRev, currency)),
                    _StatCard(
                        label: 'Deposits Held',
                        value: MoneyFormatter.format(heldDeposits, currency)),
                    _StatCard(
                        label: 'Deposits Kept',
                        value: MoneyFormatter.format(keptDeposits, currency)),
                  ],
                ),
                const SizedBox(height: 20),
                FilledButton.icon(
                  onPressed: () => context.push('/barber/bookings'),
                  icon: const Icon(Icons.calendar_month_outlined),
                  label: const Text('Manage bookings'),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: () => context.push('/barber/time-off'),
                  icon: const Icon(Icons.event_busy_outlined),
                  label: const Text('Time off & holidays'),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: () => context.push('/barber/settings'),
                  icon: const Icon(Icons.storefront_outlined),
                  label: const Text('Shop settings & payout status'),
                ),
                const SizedBox(height: 16),
                FadeButton(
                  label: 'Sign out',
                  variant: FadeButtonVariant.secondary,
                  fullWidth: true,
                  onPressed: () => confirmAndSignOut(context, ref),
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  const _StatCard({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 160,
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 6),
              Text(value, style: Theme.of(context).textTheme.titleLarge),
            ],
          ),
        ),
      ),
    );
  }
}
