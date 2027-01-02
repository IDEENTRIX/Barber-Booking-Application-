import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';

class BookingRecord {
  const BookingRecord({
    required this.bookingRef,
    required this.shopId,
    required this.chairId,
    required this.serviceName,
    required this.durationMinutes,
    required this.priceMinor,
    required this.depositMinor,
    required this.currencyCode,
    required this.startsAtUtc,
    required this.localStartsAt,
    required this.shopTimezone,
    required this.status,
    required this.depositStatus,
    this.cancellationCutoffMinutesSnapshot,
    this.freeCancellationUntilUtc,
    this.isWithinFreeCancellation = true,
    this.canClientReschedule = false,
    this.rescheduleCount = 0,
    this.source = 'online',
    this.canUndoNoShow = false,
    this.noShowTransferDueAt,
    this.noShowEligibleAt,
  });

  final String bookingRef;
  final int shopId;
  final int chairId;
  final String serviceName;
  final int durationMinutes;
  final int priceMinor;
  final int depositMinor;
  final String currencyCode;
  final String startsAtUtc;
  final String localStartsAt;
  final String shopTimezone;
  final String status;
  final String depositStatus;
  final int? cancellationCutoffMinutesSnapshot;
  final String? freeCancellationUntilUtc;
  final bool isWithinFreeCancellation;
  final bool canClientReschedule;
  final int rescheduleCount;
  final String source;
  final bool canUndoNoShow;
  final String? noShowTransferDueAt;
  final String? noShowEligibleAt;

  factory BookingRecord.fromJson(Map<String, dynamic> json) => BookingRecord(
        bookingRef: json['booking_ref'] as String,
        shopId: json['shop_id'] as int,
        chairId: json['chair_id'] as int,
        serviceName: json['service_name'] as String,
        durationMinutes: json['duration_minutes'] as int,
        priceMinor: json['price_minor'] as int,
        depositMinor: json['deposit_minor'] as int,
        currencyCode: json['currency_code'] as String,
        startsAtUtc: json['starts_at'] as String,
        localStartsAt: json['local_starts_at'] as String,
        shopTimezone: json['shop_timezone'] as String,
        status: json['status'] as String,
        depositStatus: json['deposit_status'] as String,
        cancellationCutoffMinutesSnapshot:
            json['cancellation_cutoff_minutes_snapshot'] as int?,
        freeCancellationUntilUtc: json['free_cancellation_until'] as String?,
        isWithinFreeCancellation:
            (json['is_within_free_cancellation'] as bool?) ?? true,
        canClientReschedule: (json['can_client_reschedule'] as bool?) ?? false,
        rescheduleCount: (json['reschedule_count'] as int?) ?? 0,
        source: (json['source'] as String?) ?? 'online',
        canUndoNoShow: (json['can_undo_no_show'] as bool?) ?? false,
        noShowTransferDueAt: json['no_show_transfer_due_at'] as String?,
        noShowEligibleAt: json['no_show_eligible_at'] as String?,
      );
}

final bookingRepositoryProvider = Provider<BookingRepository>(
  (ref) => BookingRepository(ref.watch(apiClientProvider)),
);

class BookingRepository {
  BookingRepository(this._api);

  final ApiClient _api;

  Future<BookingRecord> createHold({
    required int shopId,
    required int chairId,
    required int serviceId,
    required String startsAtUtc,
    String? notes,
  }) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/bookings',
        data: {
          'shop_id': shopId,
          'chair_id': chairId,
          'service_id': serviceId,
          'starts_at': startsAtUtc,
          if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
        },
      );
      return BookingRecord.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<String> createPaymentIntentClientSecret(String bookingRef) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/bookings/$bookingRef/payment-intent',
      );
      return res.data!['client_secret'] as String;
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<List<BookingRecord>> fetchMyBookings() async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>('/bookings');
      final list = res.data?['data'] as List<dynamic>? ?? [];
      return list
          .map((e) => BookingRecord.fromJson(e as Map<String, dynamic>))
          .toList();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<BookingRecord> rescheduleBooking(
    String bookingRef, {
    required int chairId,
    required String startsAtUtc,
    String? reason,
  }) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/bookings/$bookingRef/reschedule',
        data: {
          'chair_id': chairId,
          'starts_at': startsAtUtc,
          if (reason != null && reason.trim().isNotEmpty)
            'reason': reason.trim(),
        },
      );
      return BookingRecord.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<BookingRecord> cancelBooking(String bookingRef,
      {String? reason}) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/bookings/$bookingRef/cancel',
        data: {if (reason != null && reason.isNotEmpty) 'reason': reason},
      );
      return BookingRecord.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }
}
