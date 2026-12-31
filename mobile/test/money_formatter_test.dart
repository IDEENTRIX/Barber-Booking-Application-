import 'package:barberbook_mobile/core/format/money_formatter.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('formats minor units for USD and non-USD currencies', () {
    expect(MoneyFormatter.format(1500, 'usd'), '\$15.00');
    expect(MoneyFormatter.format(4250, 'GBP'), 'GBP 42.50');
  });
}
