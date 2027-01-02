import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/format/money_formatter.dart';
import '../../../core/theme/fade_tokens.dart';
import '../../../core/widgets/fade_components.dart';
import '../../../core/widgets/state_views.dart';
import '../data/payments_repository.dart';

/// Client Payments & Deposits section ("The Fade" styling).
/// Read-only Stripe TEST mode receipts & refund statuses; never stores card data.
class PaymentsScreen extends ConsumerStatefulWidget {
  const PaymentsScreen({super.key});

  @override
  ConsumerState<PaymentsScreen> createState() => _PaymentsScreenState();
}

class _PaymentsScreenState extends ConsumerState<PaymentsScreen> {
  late Future<ClientPaymentsPayload> _future;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() {
    setState(() {
      _future = ref.read(paymentsRepositoryProvider).fetchMyPayments();
    });
  }

  @override
  Widget build(BuildContext context) {
    final c = context.fade;

    return Scaffold(
      appBar: AppBar(title: const Text('Payments & Deposits')),
      body: FutureBuilder<ClientPaymentsPayload>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const LoadingStateView(label: 'Loading payments…');
          }
          if (snapshot.hasError) {
            return ErrorStateView(
              message: snapshot.error.toString(),
              onRetry: _reload,
            );
          }

          final payload = snapshot.data!;
          final s = payload.summary;

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.all(FadeSpacing.lg),
              children: [
                Text('DEPOSIT TOTALS', style: FadeTypography.displayLg(c.ink)),
                const SizedBox(height: FadeSpacing.md),
                Wrap(
                  spacing: FadeSpacing.sm,
                  runSpacing: FadeSpacing.sm,
                  children: [
                    _TotalBox(
                      label: 'Total Paid',
                      value: MoneyFormatter.format(
                          s.totalPaidMinor, s.currencyCode),
                    ),
                    _TotalBox(
                      label: 'Held',
                      value: MoneyFormatter.format(s.heldMinor, s.currencyCode),
                      highlight: true,
                    ),
                    _TotalBox(
                      label: 'Refunded',
                      value: MoneyFormatter.format(
                          s.totalRefundedMinor, s.currencyCode),
                    ),
                    _TotalBox(
                      label: 'Kept',
                      value: MoneyFormatter.format(s.keptMinor, s.currencyCode),
                      destructive: s.keptMinor > 0,
                    ),
                  ],
                ),
                const SizedBox(height: FadeSpacing.md),
                Container(
                  padding: const EdgeInsets.all(FadeSpacing.md),
                  decoration: BoxDecoration(
                    color: c.surfaceSubtle,
                    border: Border.all(color: c.border),
                    borderRadius: FadeRadius.sm,
                  ),
                  child: Text(
                    'All deposits are processed securely via Stripe (TEST mode). Card numbers are never stored on BarberBook.',
                    style: TextStyle(fontSize: 12, color: c.inkMuted),
                  ),
                ),
                const SizedBox(height: FadeSpacing.lg),
                if (payload.items.isEmpty)
                  const EmptyStateView(
                    icon: Icons.receipt_long_outlined,
                    title: 'No payments yet',
                    message:
                        'Deposit receipts and refunds will appear here after booking.',
                  )
                else
                  for (final item in payload.items)
                    Container(
                      padding:
                          const EdgeInsets.symmetric(vertical: FadeSpacing.md),
                      decoration: BoxDecoration(
                        border: Border(bottom: BorderSide(color: c.border)),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  item.serviceName,
                                  style: const TextStyle(
                                    fontSize: 15,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '${item.shopName} · ${item.bookingRef}',
                                  style: TextStyle(
                                      fontSize: 12, color: c.inkMuted),
                                ),
                                const SizedBox(height: 6),
                                FadeStatusLabel(
                                  text: item.depositStatus.replaceAll('_', ' '),
                                  icon: item.depositStatus == 'paid' ||
                                          item.depositStatus == 'applied'
                                      ? Icons.check_circle_outline
                                      : item.depositStatus == 'kept' ||
                                              item.depositStatus ==
                                                  'refund_failed'
                                          ? Icons.error_outline
                                          : Icons.info_outline,
                                  isOpen: item.depositStatus == 'paid' ||
                                      item.depositStatus == 'applied',
                                  isDestructive: item.depositStatus == 'kept' ||
                                      item.depositStatus == 'refund_failed',
                                ),
                                if (item.failureMessage != null) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    item.failureMessage!,
                                    style: TextStyle(
                                        fontSize: 12, color: c.danger),
                                  ),
                                ],
                              ],
                            ),
                          ),
                          const SizedBox(width: FadeSpacing.md),
                          Text(
                            MoneyFormatter.format(
                                item.amountMinor, item.currencyCode),
                            style: FadeTypography.price(c.ink),
                          ),
                        ],
                      ),
                    ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _TotalBox extends StatelessWidget {
  const _TotalBox({
    required this.label,
    required this.value,
    this.highlight = false,
    this.destructive = false,
  });

  final String label;
  final String value;
  final bool highlight;
  final bool destructive;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    return SizedBox(
      width: 160,
      child: Container(
        padding: const EdgeInsets.all(FadeSpacing.md),
        decoration: BoxDecoration(
          color: highlight ? c.openSlot : c.surface,
          border: Border.all(
            color: destructive
                ? c.danger
                : highlight
                    ? c.borderStrong
                    : c.border,
          ),
          borderRadius: FadeRadius.sm,
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: highlight ? c.onOpenSlot : c.inkMuted,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              value,
              style: FadeTypography.price(
                destructive
                    ? c.danger
                    : highlight
                        ? c.onOpenSlot
                        : c.ink,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
