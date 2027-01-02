import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/account/presentation/account_screen.dart';
import '../features/auth/presentation/auth_choice_screen.dart';
import '../features/auth/presentation/auth_controller.dart';
import '../features/auth/presentation/forgot_password_screen.dart';
import '../features/auth/presentation/login_screen.dart';
import '../features/auth/presentation/register_screen.dart';
import '../features/barber_bookings/presentation/barber_bookings_screen.dart';
import '../features/barber_dashboard/presentation/barber_dashboard_screen.dart';
import '../features/barber_shop_settings/presentation/barber_shop_settings_screen.dart';
import '../features/barber_time_off/presentation/barber_time_off_screen.dart';
import '../features/booking/presentation/booking_wizard_screen.dart';
import '../features/discovery/models/shop_models.dart';
import '../features/discovery/presentation/discovery_screen.dart';
import '../features/my_bookings/presentation/my_bookings_screen.dart';
import '../features/payments/presentation/payments_screen.dart';
import '../features/shop_profile/presentation/shop_detail_screen.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final authState = ref.watch(authControllerProvider);
  final hasAccountState = ref.watch(hasAccountOnDeviceProvider);

  return GoRouter(
    initialLocation: '/welcome',
    redirect: (context, state) {
      final user = authState.value;
      final hasAccount = hasAccountState.value ?? false;
      final path = state.matchedLocation;
      final isAuthRoute = path == '/welcome' ||
          path == '/login' ||
          path == '/register' ||
          path == '/forgot-password';

      if (user == null) {
        // First time opening the app after install: go straight to Create Account.
        if (!hasAccount && path == '/welcome' && !hasAccountState.isLoading) {
          return '/register';
        }
        // Returning signed-out member: show the 2-option Sign In / Create Account chooser.
        return isAuthRoute ? null : (hasAccount ? '/welcome' : '/register');
      }

      if (isAuthRoute) {
        return user.role.isBarberSide ? '/barber' : '/discover';
      }

      if (path.startsWith('/barber') && !user.role.isBarberSide) {
        return '/discover';
      }

      return null;
    },
    routes: [
      GoRoute(path: '/welcome', builder: (_, __) => const AuthChoiceScreen()),
      GoRoute(path: '/login', builder: (_, __) => const LoginScreen()),
      GoRoute(path: '/register', builder: (_, __) => const RegisterScreen()),
      GoRoute(
          path: '/forgot-password',
          builder: (_, __) => const ForgotPasswordScreen()),
      GoRoute(path: '/account', builder: (_, __) => const AccountScreen()),
      GoRoute(path: '/discover', builder: (_, __) => const DiscoveryScreen()),
      GoRoute(path: '/bookings', builder: (_, __) => const MyBookingsScreen()),
      GoRoute(path: '/payments', builder: (_, __) => const PaymentsScreen()),
      GoRoute(
        path: '/shops/:slug',
        builder: (_, state) =>
            ShopDetailScreen(slug: state.pathParameters['slug']!),
      ),
      GoRoute(
        path: '/shops/:slug/book',
        builder: (_, state) {
          final extra = state.extra as Map<String, dynamic>;
          return BookingWizardScreen(
            shop: extra['shop'] as ShopSummary,
            service: extra['service'] as ShopServiceItem,
          );
        },
      ),
      GoRoute(
          path: '/barber', builder: (_, __) => const BarberDashboardScreen()),
      GoRoute(
          path: '/barber/bookings',
          builder: (_, __) => const BarberBookingsScreen()),
      GoRoute(
          path: '/barber/time-off',
          builder: (_, __) => const BarberTimeOffScreen()),
      GoRoute(
          path: '/barber/settings',
          builder: (_, __) => const BarberShopSettingsScreen()),
    ],
  );
});
