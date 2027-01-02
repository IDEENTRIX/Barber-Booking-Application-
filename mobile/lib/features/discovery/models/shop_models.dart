class Specialty {
  const Specialty({required this.id, required this.slug, required this.name});

  final int id;
  final String slug;
  final String name;

  factory Specialty.fromJson(Map<String, dynamic> json) => Specialty(
        id: json['id'] as int,
        slug: json['slug'] as String,
        name: json['name'] as String,
      );
}

class ShopServiceItem {
  const ShopServiceItem({
    required this.id,
    required this.name,
    required this.durationMinutes,
    required this.priceMinor,
    required this.depositMinor,
    required this.currencyCode,
    this.description,
  });

  final int id;
  final String name;
  final String? description;
  final int durationMinutes;
  final int priceMinor;
  final int depositMinor;
  final String currencyCode;

  factory ShopServiceItem.fromJson(Map<String, dynamic> json) =>
      ShopServiceItem(
        id: json['id'] as int,
        name: json['name'] as String,
        description: json['description'] as String?,
        durationMinutes: json['duration_minutes'] as int,
        priceMinor: json['price_minor'] as int,
        depositMinor: json['deposit_minor'] as int,
        currencyCode: json['currency_code'] as String,
      );
}

class ShopSummary {
  const ShopSummary({
    required this.id,
    required this.name,
    required this.slug,
    required this.city,
    required this.addressLine1,
    required this.timezone,
    required this.currencyCode,
    required this.specialties,
    this.freeCancellationCutoffMinutes,
    this.nextOpenLabel,
    this.nextOpenStartsAtUtc,
    this.bookedFraction,
    this.minPriceMinor,
    this.minDepositMinor,
    this.description,
    this.services = const [],
  });

  final int id;
  final String name;
  final String slug;
  final String? description;
  final String addressLine1;
  final String city;
  final String timezone;
  final String currencyCode;
  final int? freeCancellationCutoffMinutes;
  final String? nextOpenLabel;
  final String? nextOpenStartsAtUtc;
  final double? bookedFraction;
  final int? minPriceMinor;
  final int? minDepositMinor;
  final List<Specialty> specialties;
  final List<ShopServiceItem> services;

  factory ShopSummary.fromJson(Map<String, dynamic> json) {
    final specs = (json['specialties'] as List<dynamic>? ?? [])
        .map((e) => Specialty.fromJson(e as Map<String, dynamic>))
        .toList();
    final svcs = (json['services'] as List<dynamic>? ?? [])
        .map((e) => ShopServiceItem.fromJson(e as Map<String, dynamic>))
        .toList();

    return ShopSummary(
      id: json['id'] as int,
      name: json['name'] as String,
      slug: json['slug'] as String,
      description: json['description'] as String?,
      addressLine1: json['address_line1'] as String,
      city: json['city'] as String,
      timezone: json['timezone'] as String,
      currencyCode: json['currency_code'] as String,
      freeCancellationCutoffMinutes:
          json['free_cancellation_cutoff_minutes'] as int?,
      nextOpenLabel: json['next_open_label'] as String?,
      nextOpenStartsAtUtc: json['next_open_starts_at'] as String?,
      bookedFraction: (json['booked_fraction'] as num?)?.toDouble(),
      minPriceMinor: json['min_price_minor'] as int?,
      minDepositMinor: json['min_deposit_minor'] as int?,
      specialties: specs,
      services: svcs,
    );
  }
}

class AvailableSlot {
  const AvailableSlot({
    required this.chairId,
    required this.chairName,
    required this.startsAtUtc,
    required this.endsAtUtc,
    required this.localStartsAt,
  });

  final int chairId;
  final String chairName;
  final String startsAtUtc;
  final String endsAtUtc;
  final String localStartsAt;

  factory AvailableSlot.fromJson(Map<String, dynamic> json) => AvailableSlot(
        chairId: json['chair_id'] as int,
        chairName: json['chair_name'] as String,
        startsAtUtc: json['starts_at'] as String,
        endsAtUtc: json['ends_at'] as String,
        localStartsAt: json['local_starts_at'] as String,
      );
}
