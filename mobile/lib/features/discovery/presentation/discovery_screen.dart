import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/format/money_formatter.dart';
import '../../../core/theme/fade_tokens.dart';
import '../../../core/widgets/fade_components.dart';
import '../../../core/widgets/state_views.dart';
import '../../auth/presentation/sign_out_action.dart';
import '../data/discovery_repository.dart';
import '../models/shop_models.dart';

/// Screen 1 — Discover ("The Fade" direction).
/// Ruled rows, condensed OPEN TODAY display title, quiet fade density bar,
/// and plain-language booking button (48px+ targets).
class DiscoveryScreen extends ConsumerStatefulWidget {
  const DiscoveryScreen({super.key});

  @override
  ConsumerState<DiscoveryScreen> createState() => _DiscoveryScreenState();
}

class _DiscoveryScreenState extends ConsumerState<DiscoveryScreen> {
  final _cityCtrl = TextEditingController();
  String? _selectedSpecialty;
  late Future<List<ShopSummary>> _shopsFuture;

  @override
  void initState() {
    super.initState();
    _shopsFuture = ref.read(discoveryRepositoryProvider).searchShops();
  }

  @override
  void dispose() {
    _cityCtrl.dispose();
    super.dispose();
  }

  void _runSearch() {
    setState(() {
      _shopsFuture = ref.read(discoveryRepositoryProvider).searchShops(
            city: _cityCtrl.text,
            specialty: _selectedSpecialty,
          );
    });
  }

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    final specialtiesAsync = ref.watch(specialtiesProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Find a barber'),
        actions: [
          IconButton(
            tooltip: 'My bookings',
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            onPressed: () => context.push('/bookings'),
            icon: const Icon(Icons.event_note_outlined),
          ),
          IconButton(
            tooltip: 'Payments',
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            onPressed: () => context.push('/payments'),
            icon: const Icon(Icons.payments_outlined),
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
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(
              FadeSpacing.lg,
              FadeSpacing.lg,
              FadeSpacing.lg,
              FadeSpacing.sm,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('OPEN TODAY', style: FadeTypography.displayLg(c.ink)),
                const SizedBox(height: FadeSpacing.md),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _cityCtrl,
                        decoration: const InputDecoration(
                          labelText: 'City',
                          hintText: 'Austin, Dallas, Chicago',
                          prefixIcon: Icon(Icons.location_city_outlined),
                        ),
                        textInputAction: TextInputAction.search,
                        onSubmitted: (_) => _runSearch(),
                      ),
                    ),
                    const SizedBox(width: FadeSpacing.sm),
                    FadeButton(label: 'Search', onPressed: _runSearch),
                  ],
                ),
              ],
            ),
          ),
          specialtiesAsync.when(
            loading: () => const SizedBox(height: 48),
            error: (_, __) => const SizedBox.shrink(),
            data: (specs) => SizedBox(
              height: 52,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: FadeSpacing.lg),
                itemCount: specs.length + 1,
                separatorBuilder: (_, __) =>
                    const SizedBox(width: FadeSpacing.sm),
                itemBuilder: (context, idx) {
                  final isAll = idx == 0;
                  final selected = isAll
                      ? _selectedSpecialty == null
                      : _selectedSpecialty == specs[idx - 1].slug;
                  final label = isAll ? 'All cuts' : specs[idx - 1].name;

                  return ChoiceChip(
                    label: Text(label),
                    selected: selected,
                    showCheckmark: false,
                    selectedColor: c.ink,
                    labelStyle: TextStyle(
                      color: selected ? c.bg : c.ink,
                      fontWeight: FontWeight.w600,
                    ),
                    side: BorderSide(color: selected ? c.ink : c.border),
                    shape: const RoundedRectangleBorder(
                        borderRadius: FadeRadius.sm),
                    onSelected: (_) {
                      setState(() {
                        _selectedSpecialty = isAll ? null : specs[idx - 1].slug;
                      });
                      _runSearch();
                    },
                  );
                },
              ),
            ),
          ),
          Divider(color: c.border, height: 1),
          Expanded(
            child: FutureBuilder<List<ShopSummary>>(
              future: _shopsFuture,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const LoadingStateView(label: 'Finding barbershops…');
                }
                if (snapshot.hasError) {
                  return ErrorStateView(
                    message: snapshot.error.toString(),
                    onRetry: _runSearch,
                  );
                }
                final shops = snapshot.data ?? [];
                if (shops.isEmpty) {
                  return EmptyStateView(
                    icon: Icons.content_cut,
                    title: 'No barbershops found',
                    message: 'Try clearing your city or specialty filter.',
                    actionLabel: 'Reset filters',
                    onAction: () {
                      _cityCtrl.clear();
                      setState(() => _selectedSpecialty = null);
                      _runSearch();
                    },
                  );
                }

                return RefreshIndicator(
                  onRefresh: () async => _runSearch(),
                  child: ListView.builder(
                    padding:
                        const EdgeInsets.symmetric(horizontal: FadeSpacing.lg),
                    itemCount: shops.length,
                    itemBuilder: (context, idx) {
                      final shop = shops[idx];
                      final priceMinor = shop.minPriceMinor ??
                          (shop.services.isEmpty
                              ? null
                              : shop.services
                                  .reduce((a, b) =>
                                      a.priceMinor <= b.priceMinor ? a : b)
                                  .priceMinor);
                      final depositMinor = shop.minDepositMinor ??
                          (shop.services.isEmpty
                              ? null
                              : shop.services
                                  .reduce((a, b) =>
                                      a.depositMinor <= b.depositMinor ? a : b)
                                  .depositMinor);
                      final priceLabel = priceMinor != null
                          ? MoneyFormatter.format(priceMinor, shop.currencyCode)
                          : 'Menu';
                      final depText = depositMinor != null
                          ? '${MoneyFormatter.format(depositMinor, shop.currencyCode)} deposit'
                          : 'Deposit per service';
                      final policyText = shop.freeCancellationCutoffMinutes ==
                              null
                          ? 'Free cancel anytime'
                          : shop.freeCancellationCutoffMinutes == 0
                              ? 'Non-refundable deposit'
                              : '${(shop.freeCancellationCutoffMinutes! / 60).toStringAsFixed(0)}h free cancel';

                      return FadeBarberRow(
                        shopName: shop.name,
                        meta: '${shop.city} · $depText · $policyText',
                        priceLabel: priceLabel,
                        nextOpenLabel: shop.nextOpenLabel ?? 'upcoming',
                        bookedFraction: shop.bookedFraction ?? 0.12,
                        onBook: () => context.push('/shops/${shop.slug}'),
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
