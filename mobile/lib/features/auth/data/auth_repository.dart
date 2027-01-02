import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/storage/token_storage.dart';
import '../models/app_user.dart';

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    ref.watch(apiClientProvider),
    ref.watch(tokenStorageProvider),
  );
});

class AuthRepository {
  AuthRepository(this._api, this._storage);

  final ApiClient _api;
  final TokenStorage _storage;

  Future<AppUser?> fetchCurrentUser() async {
    final token = await _storage.readToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final res = await _api.dio.get<Map<String, dynamic>>('/me');
      final data = res.data?['data'] as Map<String, dynamic>?;
      return data == null ? null : AppUser.fromJson(data);
    } on Object catch (_) {
      await _storage.clearToken();
      return null;
    }
  }

  Future<AppUser> login(
      {required String email, required String password}) async {
    try {
      final res = await _api.dio.post<Map<String, dynamic>>(
        '/auth/login',
        data: {
          'email': email,
          'password': password,
          'device_name': 'flutter-mobile'
        },
      );
      final body = res.data!;
      await _storage.writeToken(body['token'] as String);
      return AppUser.fromJson(body['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<AppUser> register({
    required bool asBarber,
    required String name,
    required String email,
    required String phoneE164,
    required String password,
    required String passwordConfirmation,
    required bool smsOptIn,
  }) async {
    try {
      final endpoint =
          asBarber ? '/auth/register/barber' : '/auth/register/client';
      final res = await _api.dio.post<Map<String, dynamic>>(
        endpoint,
        data: {
          'name': name,
          'email': email,
          'phone_e164': phoneE164,
          'password': password,
          'password_confirmation': passwordConfirmation,
          'sms_opt_in': smsOptIn,
          'device_name': 'flutter-mobile',
        },
      );
      final body = res.data!;
      await _storage.writeToken(body['token'] as String);
      return AppUser.fromJson(body['user'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<void> forgotPassword(String email) async {
    try {
      await _api.dio.post<Map<String, dynamic>>(
        '/auth/forgot-password',
        data: {'email': email},
      );
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<AppUser> updateProfile({
    String? name,
    String? phoneE164,
    String? timezone,
    bool? smsOptIn,
  }) async {
    try {
      final payload = <String, dynamic>{
        if (name != null) 'name': name,
        if (phoneE164 != null) 'phone_e164': phoneE164,
        if (timezone != null) 'preferred_timezone': timezone,
        if (smsOptIn != null) 'sms_opt_in': smsOptIn,
      };
      final res =
          await _api.dio.patch<Map<String, dynamic>>('/me', data: payload);
      return AppUser.fromJson(res.data!['data'] as Map<String, dynamic>);
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }

  Future<void> logout() async {
    try {
      await _api.dio.post<void>('/auth/logout');
    } catch (_) {
      // Clear local token even if server token is already revoked.
    } finally {
      await _storage.clearToken();
    }
  }

  Future<void> deleteAccount(String currentPassword) async {
    try {
      await _api.dio.delete<void>(
        '/me',
        data: {'current_password': currentPassword},
      );
      await _storage.clearToken();
    } catch (e) {
      throw ApiClient.mapError(e);
    }
  }
}
