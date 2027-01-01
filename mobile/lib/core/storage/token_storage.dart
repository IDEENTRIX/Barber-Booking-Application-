import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

final tokenStorageProvider = Provider<TokenStorage>((ref) => TokenStorage());

class TokenStorage {
  TokenStorage({FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage();

  static const String _tokenKey = 'sanctum_bearer_token';
  static const String _hasAccountKey = 'has_account_on_device';
  final FlutterSecureStorage _storage;

  Future<String?> readToken() => _storage.read(key: _tokenKey);

  Future<void> writeToken(String token) =>
      _storage.write(key: _tokenKey, value: token);

  Future<void> clearToken() => _storage.delete(key: _tokenKey);

  /// Persists across sign-outs so reopening the app shows the 2-option
  /// Sign In / Create New Account chooser instead of forcing fresh sign-up.
  Future<bool> readHasAccountOnDevice() async {
    final val = await _storage.read(key: _hasAccountKey);
    return val == '1';
  }

  Future<void> markAccountOnDevice() =>
      _storage.write(key: _hasAccountKey, value: '1');
}
