import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';

class ClientPaymentSummary {
  const ClientPaymentSummary({
    required this.currencyCode,
    required this.totalPaidMinor,
    required this.totalRefundedMinor,
    required this.heldMinor,
    required this.keptMinor,
    required this.count,
  });

  final String currencyCode;
  final int totalPaidMinor;
  final int totalRefundedMinor;
  final int heldMinor;
  final int keptMinor;
  final int count;

  factory ClientPaymentSummary.fromJson(Map<String, dynamic> json) =>
      ClientPaymentSummary(
        currencyCode: (json['currency_code'] as String?) ?? 'USD',
        totalPaidMinor: (json['total_paid_minor'] as int?) ?? 0,
        totalRefundedMinor: (json['total_refunded_minor'] as int?) ?? 0,
        heldMinor: (json['held_minor'] as int?) ?? 0,
        keptMinor: (json['kept_minor'] as int?) ?? 0,
        count: (json['count'] as int?) ?? 0,
      );
}

class ClientPaymentRecord {
  const ClientPaymentRecord({
    required this.id,
    required this.bookingRef,
    required this.shopName,
    required this.serviceName,
    required this.amountMinor,
    required this.currencyCode,
    required this.status,
    required this.depositStatus,
    this.paidAt,
    this.refundStatus,
    this.failureMessage,
  });

  final int id;
  final String bookingRef;
  final String shopName;
  final String serviceName;
  final int amountMinor;
  final String currencyCode;
  final String status;
  final String depositStatus;
  final String? paidAt;
  final String? refundStatus;
  final String? failureMessage;

  factory ClientPaymentRecord.fromJson(Map<String, dynamic> json) =>
      ClientPaymentRecord(
        id: json['id'] as int,
        bookingRef: json['booking_ref'] as String,
        shopName: json['shop_name'] as String,
        serviceName: json['service_name'] as String,
        amountMinor: json['amount_minor'] as int,
        currencyCode: json['currency_code'] as String,
        status: json['status'] as String,
        depositStatus: json['deposit_status'] as String,
        paidAt: json['paid_at'] as String?,
        refundStatus: json['refund_status'] as String?,
        failureMessage: json['failure_message'] as String?,
      );
}

class ClientPaymentsPayload {
  const ClientPaymentsPayload({
    required this.summary,
    required this.items,
  });

  final ClientPaymentSummary summary;
  final List<ClientPaymentRecord> items;
}

final paymentsRepositoryProvider = Provider<PaymentsRepository>(
  (ref) => PaymentsRepository(ref.watch(apiClientProvider)),
);

class PaymentsRepository {
  PaymentsRepository(this._api);

  final ApiClient _api;

  Future<ClientPaymentsPayload> fetchMyPayments() async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>('/payments');
      final summaryJson =
          (res.data?['summary'] as Map<String, dynamic>?) ?? const {};
      final list = res.data?['data'] as List<dynamic>? ?? [];
      return ClientPaymentsPayload(
        summary: ClientPaymentSummary.fromJson(summaryJson),
        items: list
            .map((e) => ClientPaymentRecord.fromJson(e as Map<String, dynamic>))
            .toList(),
      );
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }
}
