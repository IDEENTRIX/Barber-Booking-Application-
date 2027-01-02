import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../models/shop_models.dart';

final discoveryRepositoryProvider = Provider<DiscoveryRepository>(
  (ref) => DiscoveryRepository(ref.watch(apiClientProvider)),
);

final specialtiesProvider = FutureProvider<List<Specialty>>(
  (ref) => ref.watch(discoveryRepositoryProvider).fetchSpecialties(),
);

class DiscoveryRepository {
  DiscoveryRepository(this._api);

  final ApiClient _api;

  Future<List<Specialty>> fetchSpecialties() async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>('/specialties');
      final list = res.data?['data'] as List<dynamic>? ?? [];
      return list
          .map((e) => Specialty.fromJson(e as Map<String, dynamic>))
          .toList();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<List<ShopSummary>> searchShops(
      {String? city, String? specialty}) async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>(
        '/shops',
        queryParameters: {
          if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
          if (specialty != null && specialty.isNotEmpty) 'specialty': specialty,
        },
      );
      final list = res.data?['data'] as List<dynamic>? ?? [];
      return list
          .map((e) => ShopSummary.fromJson(e as Map<String, dynamic>))
          .toList();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<ShopSummary> fetchShopDetail(String slug) async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>('/shops/$slug');
      return ShopSummary.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<List<AvailableSlot>> fetchAvailability({
    required String slug,
    required int serviceId,
    required String date,
  }) async {
    try {
      final res = await _api.dio.get<Map<String, dynamic>>(
        '/shops/$slug/availability',
        queryParameters: {'service_id': serviceId, 'date': date},
      );
      final list = res.data?['slots'] as List<dynamic>? ?? [];
      return list
          .map((e) => AvailableSlot.fromJson(e as Map<String, dynamic>))
          .toList();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }
}
