import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_config.dart';
import '../storage/token_storage.dart';

final apiClientProvider = Provider<ApiClient>((ref) {
  final storage = ref.watch(tokenStorageProvider);
  return ApiClient(storage);
});

class ApiException implements Exception {
  const ApiException(this.message, {this.statusCode});

  final String message;
  final int? statusCode;

  @override
  String toString() => message;
}

class ApiClient {
  ApiClient(this._tokenStorage)
      : dio = Dio(
          BaseOptions(
            baseUrl: AppConfig.apiBaseUrl,
            connectTimeout: const Duration(seconds: 10),
            receiveTimeout: const Duration(seconds: 15),
            headers: const {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          ),
        ) {
    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _tokenStorage.readToken();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );
  }

  final TokenStorage _tokenStorage;
  final Dio dio;

  static ApiException mapError(Object error) {
    if (error is ApiException) {
      return error;
    }

    if (error is DioException) {
      final responseData = error.response?.data;
      final statusCode = error.response?.statusCode;

      if (responseData is Map<String, dynamic>) {
        final message = responseData['message'];
        if (message is String && message.isNotEmpty) {
          return ApiException(message, statusCode: statusCode);
        }
      }

      if (statusCode == 401) {
        return const ApiException('Please sign in again.', statusCode: 401);
      }
      if (statusCode == 403) {
        return const ApiException('You do not have permission for this action.',
            statusCode: 403);
      }
      if (statusCode == 409) {
        return const ApiException(
            'That time slot was just taken. Please pick another.',
            statusCode: 409);
      }
      if (statusCode == 429) {
        return const ApiException(
            'Too many requests. Please wait a moment and try again.',
            statusCode: 429);
      }

      return ApiException(
        'Network error. Please check your connection and try again.',
        statusCode: statusCode,
      );
    }

    return const ApiException('Something went wrong. Please try again.');
  }
}
