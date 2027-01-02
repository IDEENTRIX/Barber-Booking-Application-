import 'package:barberbook_mobile/core/widgets/state_views.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('renders loading, empty, error, and success states',
      (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: LoadingStateView(label: 'Fetching slots')),
      ),
    );
    expect(find.text('Fetching slots'), findsOneWidget);

    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: EmptyStateView(
            icon: Icons.content_cut,
            title: 'Nothing here',
            message: 'Try again later.',
          ),
        ),
      ),
    );
    expect(find.text('Nothing here'), findsOneWidget);

    var retried = false;
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: ErrorStateView(
            message: 'Offline',
            onRetry: () => retried = true,
          ),
        ),
      ),
    );
    await tester.tap(find.text('Try again'));
    expect(retried, isTrue);

    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: SuccessBanner(message: 'Saved!')),
      ),
    );
    expect(find.text('Saved!'), findsOneWidget);
  });
}
