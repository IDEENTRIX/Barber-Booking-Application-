import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../booking/data/booking_repository.dart';

class BarberStripeStatus {
  const BarberStripeStatus({
    required this.onboardingStatus,
    required this.chargesEnabled,
    required this.payoutsEnabled,
    required this.subscriptionPlanType,
    required this.subscriptionActive,
  });

  final String onboardingStatus;
  final bool chargesEnabled;
  final bool payoutsEnabled;
  final String subscriptionPlanType;
  final bool subscriptionActive;

  factory BarberStripeStatus.fromJson(Map<String, dynamic> json) =>
      BarberStripeStatus(
        onboardingStatus:
            (json['onboarding_status'] as String?) ?? 'not_started',
        chargesEnabled: (json['charges_enabled'] as bool?) ?? false,
        payoutsEnabled: (json['payouts_enabled'] as bool?) ?? false,
        subscriptionPlanType:
            (json['subscription_plan_type'] as String?) ?? 'none',
        subscriptionActive: (json['subscription_active'] as bool?) ?? false,
      );
}

final barberRepositoryProvider = Provider<BarberRepository>(
  (ref) => BarberRepository(ref.watch(apiClientProvider)),
);

class BarberRepository {
  BarberRepository(this._api);

  final ApiClient _api;

  Future<List<BookingRecord>> fetchBookings({String? status}) async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>(
        '/barber/bookings',
        queryParameters: {
          if (status != null && status.isNotEmpty) 'status': status
        },
      );
      final list = res.data?['data'] as List<dynamic>? ?? [];
      return list
          .map((e) => BookingRecord.fromJson(e as Map<String, dynamic>))
          .toList();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<BookingRecord> performBookingAction(String bookingRef, String action,
      {String? reason}) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/barber/bookings/$bookingRef/$action',
        data: action == 'cancel' && reason != null && reason.isNotEmpty
            ? {'reason': reason}
            : null,
      );
      return BookingRecord.fromJson(res.data!['data'] as Map<String, dynamic>);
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
        '/barber/bookings/$bookingRef/reschedule',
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

  Future<BookingRecord> createManualBooking({
    required int chairId,
    required int serviceId,
    required String startsAtUtc,
    required String clientName,
    String? clientPhone,
    String? clientEmail,
    String? notes,
    bool smsConsentGiven = false,
  }) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/barber/bookings/manual',
        data: {
          'chair_id': chairId,
          'service_id': serviceId,
          'starts_at': startsAtUtc,
          'client_name': clientName,
          if (clientPhone != null && clientPhone.trim().isNotEmpty)
            'client_phone': clientPhone.trim(),
          if (clientEmail != null && clientEmail.trim().isNotEmpty)
            'client_email': clientEmail.trim(),
          if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
          'sms_consent_given': smsConsentGiven,
        },
      );
      return BookingRecord.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<BookingRecord> undoNoShow(String bookingRef, {String? reason}) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/barber/bookings/$bookingRef/undo-no-show',
        data: {
          if (reason != null && reason.trim().isNotEmpty)
            'reason': reason.trim(),
        },
      );
      return BookingRecord.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<List<Map<String, dynamic>>> fetchTimeOff() async {
    try {
      final res =
          await _api.dio.get<Map<String, dynamic>>('/barber/exceptions');
      final list = res.data?['data'] as List<dynamic>? ?? [];
      return list.cast<Map<String, dynamic>>();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> previewTimeOffConflicts({
    int? chairId,
    required String startsAtUtc,
    required String endsAtUtc,
  }) async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>(
        '/barber/exceptions/conflicts',
        queryParameters: {
          if (chairId != null) 'chair_id': chairId,
          'starts_at': startsAtUtc,
          'ends_at': endsAtUtc,
        },
      );
      return (res.data?['warnings'] as Map<String, dynamic>?) ?? const {};
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> createTimeOff({
    int? chairId,
    required String exceptionType,
    required String startsAtUtc,
    required String endsAtUtc,
    String? reason,
  }) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/barber/exceptions',
        data: {
          if (chairId != null) 'chair_id': chairId,
          'exception_type': exceptionType,
          'starts_at': startsAtUtc,
          'ends_at': endsAtUtc,
          if (reason != null && reason.trim().isNotEmpty)
            'reason': reason.trim(),
        },
      );
      return res.data ?? const {};
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<void> deleteTimeOff(int exceptionId) async {
    try {
      await _api.dio.delete<void>('/barber/exceptions/$exceptionId');
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<BarberStripeStatus> fetchStripeStatus() async {
    try {
      final res =
          await _api.dio.get<Map<String, dynamic>>('/barber/stripe/status');
      return BarberStripeStatus.fromJson(res.data!);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<Map<String, dynamic>> fetchShop() async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>('/barber/shop');
      return res.data!['data'] as Map<String, dynamic>;
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<void> updateShop(Map<String, dynamic> payload) async {
    try {
      await _api.dio.patch<Map<String, dynamic>>('/barber/shop', data: payload);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }
}
