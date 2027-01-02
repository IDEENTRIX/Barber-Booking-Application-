import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/widgets/state_views.dart';
import '../../barber_dashboard/data/barber_repository.dart';

class BarberTimeOffScreen extends ConsumerStatefulWidget {
  const BarberTimeOffScreen({super.key});

  @override
  ConsumerState<BarberTimeOffScreen> createState() =>
      _BarberTimeOffScreenState();
}

class _BarberTimeOffScreenState extends ConsumerState<BarberTimeOffScreen> {
  late Future<List<Map<String, dynamic>>> _future;
  String? _banner;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  void _reload() {
    setState(() {
      _future = ref.read(barberRepositoryProvider).fetchTimeOff();
    });
  }

  Future<void> _addTimeOff() async {
    final chairCtrl = TextEditingController();
    final startCtrl = TextEditingController();
    final endCtrl = TextEditingController();
    final reasonCtrl = TextEditingController();
    String type = 'break';

    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: const Text('Add time off'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: type,
                  decoration: const InputDecoration(labelText: 'Type'),
                  items: const [
                    DropdownMenuItem(value: 'break', child: Text('Break')),
                    DropdownMenuItem(value: 'holiday', child: Text('Holiday')),
                    DropdownMenuItem(
                        value: 'blocked', child: Text('Blocked Time')),
                  ],
                  onChanged: (v) => setDialogState(() => type = v ?? 'blocked'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: chairCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Chair ID (blank = whole shop for owners)',
                  ),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: startCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Starts (UTC ISO-8601)',
                    hintText: '2027-01-15T12:00:00Z',
                  ),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: endCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Ends (UTC ISO-8601)',
                    hintText: '2027-01-15T14:00:00Z',
                  ),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: reasonCtrl,
                  decoration:
                      const InputDecoration(labelText: 'Reason (optional)'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Cancel')),
            FilledButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Save')),
          ],
        ),
      ),
    );
    if (ok != true) return;

    final repo = ref.read(barberRepositoryProvider);
    final chairId = int.tryParse(chairCtrl.text.trim());
    final startsAt = startCtrl.text.trim();
    final endsAt = endCtrl.text.trim();
    final reason = reasonCtrl.text.trim();

    try {
      final warnings = await repo.previewTimeOffConflicts(
        chairId: chairId,
        startsAtUtc: startsAt,
        endsAtUtc: endsAt,
      );
      final count = (warnings['conflicting_bookings_count'] as int?) ?? 0;

      if (count > 0 && mounted) {
        final proceed = await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
            title: Text('$count conflicting booking(s)'),
            content: const Text(
              'Saving this time off will NOT cancel existing bookings. Please reschedule or cancel them manually.',
            ),
            actions: [
              TextButton(
                  onPressed: () => Navigator.pop(context, false),
                  child: const Text('Cancel')),
              FilledButton(
                  onPressed: () => Navigator.pop(context, true),
                  child: const Text('Save anyway')),
            ],
          ),
        );
        if (proceed != true) return;
      }

      await repo.createTimeOff(
        chairId: chairId,
        exceptionType: type,
        startsAtUtc: startsAt,
        endsAtUtc: endsAt,
        reason: reason.isEmpty ? null : reason,
      );
      if (!mounted) return;
      setState(() => _banner = count > 0
          ? 'Time off saved. $count existing booking(s) need manual follow-up.'
          : 'Time off saved.');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _delete(int id) async {
    try {
      await ref.read(barberRepositoryProvider).deleteTimeOff(id);
      if (!mounted) return;
      setState(() => _banner = 'Time off removed; slots restored.');
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Time Off & Holidays')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _addTimeOff,
        icon: const Icon(Icons.add),
        label: const Text('Add time off'),
      ),
      body: Column(
        children: [
          if (_banner != null)
            Padding(
              padding: const EdgeInsets.all(16),
              child: SuccessBanner(message: _banner!),
            ),
          Expanded(
            child: FutureBuilder<List<Map<String, dynamic>>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const LoadingStateView(label: 'Loading time off…');
                }
                if (snapshot.hasError) {
                  return ErrorStateView(
                      message: snapshot.error.toString(), onRetry: _reload);
                }
                final items = snapshot.data ?? [];
                if (items.isEmpty) {
                  return const EmptyStateView(
                    icon: Icons.event_busy_outlined,
                    title: 'No blocked times',
                    message:
                        'Add breaks, holidays, or chair blocks to close open slots.',
                  );
                }

                return RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    itemBuilder: (context, i) {
                      final ex = items[i];
                      final chair = ex['chair_id'] == null
                          ? 'Whole shop'
                          : 'Chair ${ex['chair_id']}';
                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        child: ListTile(
                          title: Text('${ex['exception_type']} · $chair'),
                          subtitle: Text(
                              '${ex['starts_at']} → ${ex['ends_at']}\n${ex['reason'] ?? ''}'),
                          isThreeLine: true,
                          trailing: IconButton(
                            icon: const Icon(Icons.delete_outline),
                            onPressed: () => _delete(ex['id'] as int),
                          ),
                        ),
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
