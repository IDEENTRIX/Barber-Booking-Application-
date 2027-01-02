enum UserRole {
  client,
  barber,
  shopOwner,
  admin;

  static UserRole fromApi(String value) {
    return switch (value) {
      'barber' => UserRole.barber,
      'shop_owner' => UserRole.shopOwner,
      'admin' => UserRole.admin,
      _ => UserRole.client,
    };
  }

  bool get isBarberSide =>
      this == UserRole.barber || this == UserRole.shopOwner;
}

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    required this.preferredTimezone,
    required this.smsOptIn,
    this.phoneE164,
  });

  final int id;
  final String name;
  final String email;
  final String? phoneE164;
  final UserRole role;
  final String preferredTimezone;
  final bool smsOptIn;

  factory AppUser.fromJson(Map<String, dynamic> json) {
    return AppUser(
      id: json['id'] as int,
      name: json['name'] as String,
      email: json['email'] as String,
      phoneE164: json['phone_e164'] as String?,
      role: UserRole.fromApi(json['role'] as String),
      preferredTimezone: (json['preferred_timezone'] as String?) ?? 'UTC',
      smsOptIn: (json['sms_opt_in'] as bool?) ?? true,
    );
  }
}
