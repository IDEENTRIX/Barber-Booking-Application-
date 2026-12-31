import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/widgets/state_views.dart';
import '../data/discovery_repository.dart';
import '../models/shop_models.dart';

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
    final specialtiesAsync = ref.watch(specialtiesProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Find a barber'),
        actions: [
          IconButton(
            tooltip: 'My bookings',
            onPressed: () => context.push('/bookings'),
            icon: const Icon(Icons.event_note_outlined),
          ),
          IconButton(
            tooltip: 'Account',
            onPressed: () => context.push('/account'),
            icon: const Icon(Icons.person_outline),
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _cityCtrl,
                    decoration: const InputDecoration(
                      labelText: 'City',
                      prefixIcon: Icon(Icons.location_city_outlined),
                    ),
                    textInputAction: TextInputAction.search,
                    onSubmitted: (_) => _runSearch(),
                  ),
                ),
                const SizedBox(width: 8),
                Semantics(
                  button: true,
                  label: 'Search shops',
                  child: IconButton.filled(
                    onPressed: _runSearch,
                    icon: const Icon(Icons.search),
                  ),
                ),
              ],
            ),
          ),
          specialtiesAsync.when(
            loading: () => const SizedBox(height: 44),
            error: (_, __) => const SizedBox.shrink(),
            data: (specs) => SizedBox(
              height: 48,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 16),
                itemCount: specs.length,
                separatorBuilder: (_, __) => const SizedBox(width: 8),
                itemBuilder: (context, idx) {
                  final spec = specs[idx];
                  final selected = _selectedSpecialty == spec.slug;
                  return FilterChip(
                    label: Text(spec.name),
                    selected: selected,
                    onSelected: (_) {
                      setState(() {
                        _selectedSpecialty = selected ? null : spec.slug;
                      });
                      _runSearch();
                    },
                  );
                },
              ),
            ),
          ),
          const SizedBox(height: 8),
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

                return ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: shops.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 12),
                  itemBuilder: (context, idx) {
                    final shop = shops[idx];
                    return Card(
                      child: ListTile(
                        title: Text(shop.name),
                        subtitle: Text(
                          '${shop.addressLine1}, ${shop.city}'
                          '${shop.specialties.isNotEmpty ? '\n${shop.specialties.map((s) => s.name).join(' · ')}' : ''}',
                        ),
                        isThreeLine: shop.specialties.isNotEmpty,
                        trailing: const Icon(Icons.chevron_right),
                        onTap: () => context.push('/shops/${shop.slug}'),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
