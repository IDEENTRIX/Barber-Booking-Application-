import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/format/money_formatter.dart';
import '../../../core/widgets/state_views.dart';
import '../../discovery/data/discovery_repository.dart';
import '../../discovery/models/shop_models.dart';

class ShopDetailScreen extends ConsumerWidget {
  const ShopDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return Scaffold(
      appBar: AppBar(title: const Text('Shop')),
      body: FutureBuilder<ShopSummary>(
        future: ref.read(discoveryRepositoryProvider).fetchShopDetail(slug),
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const LoadingStateView(label: 'Loading shop…');
          }
          if (snapshot.hasError) {
            return ErrorStateView(message: snapshot.error.toString());
          }
          final shop = snapshot.data;
          if (shop == null) {
            return const EmptyStateView(
              icon: Icons.storefront_outlined,
              title: 'Shop not found',
              message: 'This barbershop is no longer available.',
            );
          }

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Text(shop.name, style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 4),
              Text('${shop.addressLine1}, ${shop.city} · ${shop.timezone}'),
              if (shop.description != null && shop.description!.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(shop.description!),
              ],
              const SizedBox(height: 20),
              Text('Services', style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              if (shop.services.isEmpty)
                const EmptyStateView(
                  icon: Icons.content_cut,
                  title: 'No services listed yet',
                  message: 'Check back soon for bookable services.',
                )
              else
                ...shop.services.map(
                  (svc) => Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: ListTile(
                      title: Text(svc.name),
                      subtitle: Text(
                        '${svc.durationMinutes} min · '
                        'Deposit ${MoneyFormatter.format(svc.depositMinor, svc.currencyCode)}',
                      ),
                      trailing: Text(
                        MoneyFormatter.format(svc.priceMinor, svc.currencyCode),
                        style: Theme.of(context).textTheme.titleSmall,
                      ),
                      onTap: () => context.push(
                        '/shops/${shop.slug}/book',
                        extra: {'shop': shop, 'service': svc},
                      ),
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}
