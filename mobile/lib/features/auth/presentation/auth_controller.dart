import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../data/auth_repository.dart';
import '../models/app_user.dart';

final authControllerProvider =
    AsyncNotifierProvider<AuthController, AppUser?>(AuthController.new);

class AuthController extends AsyncNotifier<AppUser?> {
  @override
  Future<AppUser?> build() {
    return ref.read(authRepositoryProvider).fetchCurrentUser();
  }

  Future<void> login(String email, String password) async {
    state = const AsyncLoading();
    final next = await AsyncValue.guard(
      () => ref.read(authRepositoryProvider).login(email: email, password: password),
    );
    if (ref.mounted) {
      state = next;
    }
  }

  Future<void> register({
    required bool asBarber,
    required String name,
    required String email,
    required String phoneE164,
    required String password,
    required String passwordConfirmation,
    required bool smsOptIn,
  }) async {
    state = const AsyncLoading();
    final next = await AsyncValue.guard(
      () => ref.read(authRepositoryProvider).register(
            asBarber: asBarber,
            name: name,
            email: email,
            phoneE164: phoneE164,
            password: password,
            passwordConfirmation: passwordConfirmation,
            smsOptIn: smsOptIn,
          ),
    );
    if (ref.mounted) {
      state = next;
    }
  }

  Future<void> updateProfile({
    String? name,
    String? phoneE164,
    String? timezone,
    bool? smsOptIn,
  }) async {
    final user = await ref.read(authRepositoryProvider).updateProfile(
          name: name,
          phoneE164: phoneE164,
          timezone: timezone,
          smsOptIn: smsOptIn,
        );
    if (ref.mounted) {
      state = AsyncData(user);
    }
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
    if (ref.mounted) {
      state = const AsyncData(null);
    }
  }

  Future<void> deleteAccount(String currentPassword) async {
    await ref.read(authRepositoryProvider).deleteAccount(currentPassword);
    if (ref.mounted) {
      state = const AsyncData(null);
    }
  }
}
