import 'package:intl/intl.dart';

class MoneyFormatter {
  const MoneyFormatter._();

  static String format(int amountMinor, String currencyCode) {
    final code = currencyCode.toUpperCase();
    final value = amountMinor / 100.0;
    final formatter = NumberFormat.currency(
      name: code,
      symbol: code == 'USD' ? '\$' : '$code ',
      decimalDigits: 2,
    );
    return formatter.format(value);
  }
}
