import 'package:flutter/material.dart';

import '../theme/fade_tokens.dart';

/// 1. Buttons (primary, secondary, destructive) — always 48px+ touch target.
enum FadeButtonVariant { primary, secondary, danger }

class FadeButton extends StatelessWidget {
  const FadeButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.variant = FadeButtonVariant.primary,
    this.loading = false,
    this.fullWidth = false,
  });

  final String label;
  final VoidCallback? onPressed;
  final FadeButtonVariant variant;
  final bool loading;
  final bool fullWidth;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    final bg = switch (variant) {
      FadeButtonVariant.primary => c.primary,
      FadeButtonVariant.secondary => c.surface,
      FadeButtonVariant.danger => c.danger,
    };
    final fg = switch (variant) {
      FadeButtonVariant.primary => c.onPrimary,
      FadeButtonVariant.secondary => c.ink,
      FadeButtonVariant.danger => c.onDanger,
    };
    final side = variant == FadeButtonVariant.secondary
        ? BorderSide(color: c.border)
        : BorderSide.none;

    final button = SizedBox(
      height: FadeSpacing.touchMin,
      child: ElevatedButton(
        onPressed: loading ? null : onPressed,
        style: ElevatedButton.styleFrom(
          backgroundColor: bg,
          foregroundColor: fg,
          elevation: 0,
          side: side,
          shape: const RoundedRectangleBorder(borderRadius: FadeRadius.sm),
          padding: const EdgeInsets.symmetric(horizontal: FadeSpacing.lg),
        ),
        child: loading
            ? SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2, color: fg),
              )
            : Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
      ),
    );

    return fullWidth ? SizedBox(width: double.infinity, child: button) : button;
  }
}

/// 2. Text Input with crisp edges and accessible labels.
class FadeTextField extends StatelessWidget {
  const FadeTextField({
    super.key,
    required this.label,
    this.controller,
    this.hint,
    this.errorText,
    this.keyboardType,
    this.obscureText = false,
  });

  final String label;
  final TextEditingController? controller;
  final String? hint;
  final String? errorText;
  final TextInputType? keyboardType;
  final bool obscureText;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label,
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
        const SizedBox(height: FadeSpacing.xs),
        TextField(
          controller: controller,
          keyboardType: keyboardType,
          obscureText: obscureText,
          decoration: InputDecoration(hintText: hint, errorText: errorText),
        ),
      ],
    );
  }
}

/// 3. Status Label — ALWAYS icon + text, never color alone.
class FadeStatusLabel extends StatelessWidget {
  const FadeStatusLabel({
    super.key,
    required this.text,
    required this.icon,
    this.isOpen = false,
    this.isDestructive = false,
  });

  final String text;
  final IconData icon;
  final bool isOpen;
  final bool isDestructive;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    final bg = isDestructive
        ? c.dangerSurface
        : isOpen
            ? c.openSlot
            : c.surfaceSubtle;
    final fg = isDestructive
        ? c.danger
        : isOpen
            ? c.onOpenSlot
            : c.ink;
    final border = isDestructive
        ? c.danger
        : isOpen
            ? c.borderStrong
            : c.border;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        border: Border.all(color: border),
        borderRadius: FadeRadius.xs,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: fg),
          const SizedBox(width: 6),
          Text(
            text,
            style:
                TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: fg),
          ),
        ],
      ),
    );
  }
}

/// 4. Signature Time Picker: draggable horizontal fade strip + tappable fallback list.
class FadeSlotOption {
  const FadeSlotOption({required this.label, required this.chairName});

  final String label;
  final String chairName;
}

class FadeTimePicker extends StatelessWidget {
  const FadeTimePicker({
    super.key,
    required this.slots,
    required this.selectedIndex,
    required this.onSelected,
  });

  final List<FadeSlotOption> slots;
  final int selectedIndex;
  final ValueChanged<int> onSelected;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    if (slots.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(FadeSpacing.lg),
        decoration: BoxDecoration(
          border: Border.all(color: c.border),
          borderRadius: FadeRadius.sm,
        ),
        child: Text('No open times on this day.',
            style: TextStyle(color: c.inkMuted)),
      );
    }

    final reducedMotion =
        MediaQuery.maybeOf(context)?.disableAnimations ?? false;
    final safeIdx = selectedIndex.clamp(0, slots.length - 1);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TweenAnimationBuilder<double>(
          tween: Tween(begin: reducedMotion ? 1.0 : 0.25, end: 1.0),
          duration: reducedMotion ? Duration.zero : FadeMotion.stripEntrance,
          curve: FadeMotion.curve,
          builder: (context, opacity, child) =>
              Opacity(opacity: opacity, child: child),
          child: Container(
            height: 52,
            decoration: BoxDecoration(
              border: Border.all(color: c.borderStrong),
              borderRadius: FadeRadius.sm,
              gradient: LinearGradient(
                colors: [c.bookedSlot, c.inkMuted, c.openSlot, c.bookedSlot],
                stops: const [0.0, 0.34, 0.64, 1.0],
              ),
            ),
            child: Semantics(
              label: 'Drag to snap to an open appointment time',
              child: Slider(
                value: safeIdx.toDouble(),
                min: 0,
                max: (slots.length - 1).toDouble(),
                divisions: slots.length > 1 ? slots.length - 1 : null,
                activeColor: c.primary,
                inactiveColor: Colors.transparent,
                onChanged: (v) => onSelected(v.round()),
              ),
            ),
          ),
        ),
        const SizedBox(height: FadeSpacing.md),
        Text('Or tap a time',
            style: TextStyle(
                fontSize: 12, fontWeight: FontWeight.w600, color: c.inkMuted)),
        const SizedBox(height: FadeSpacing.xs),
        Wrap(
          spacing: FadeSpacing.sm,
          runSpacing: FadeSpacing.sm,
          children: [
            for (var i = 0; i < slots.length; i++)
              Semantics(
                button: true,
                selected: i == safeIdx,
                child: InkWell(
                  onTap: () => onSelected(i),
                  borderRadius: FadeRadius.sm,
                  child: Container(
                    constraints: const BoxConstraints(
                        minHeight: FadeSpacing.touchMin, minWidth: 112),
                    padding:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    decoration: BoxDecoration(
                      color: i == safeIdx ? c.openSlot : c.surface,
                      border: Border.all(
                        color: i == safeIdx ? c.primary : c.border,
                        width: i == safeIdx ? 2 : 1,
                      ),
                      borderRadius: FadeRadius.sm,
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(
                          slots[i].label,
                          style: FadeTypography.price(c.ink)
                              .copyWith(fontSize: 20),
                        ),
                        Text(slots[i].chairName,
                            style: TextStyle(fontSize: 12, color: c.inkMuted)),
                      ],
                    ),
                  ),
                ),
              ),
          ],
        ),
      ],
    );
  }
}

/// 5. Booking Card with crisp edges, status icon+label, and clear deposit line.
class FadeBookingCard extends StatelessWidget {
  const FadeBookingCard({
    super.key,
    required this.timeLabel,
    required this.title,
    required this.subtitle,
    required this.depositLine,
    required this.statusLabel,
    this.actions = const [],
  });

  final String timeLabel;
  final String title;
  final String subtitle;
  final String depositLine;
  final FadeStatusLabel statusLabel;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    return Container(
      padding: const EdgeInsets.all(FadeSpacing.lg),
      decoration: BoxDecoration(
        color: c.surface,
        border: Border.all(color: c.border),
        borderRadius: FadeRadius.sm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(timeLabel, style: FadeTypography.displayLg(c.ink)),
              statusLabel,
            ],
          ),
          const SizedBox(height: FadeSpacing.xs),
          Text(title,
              style:
                  const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
          Text(subtitle, style: TextStyle(fontSize: 13, color: c.inkMuted)),
          const SizedBox(height: FadeSpacing.xs),
          Text(depositLine,
              style: TextStyle(
                  fontSize: 12, fontWeight: FontWeight.w600, color: c.ink)),
          if (actions.isNotEmpty) ...[
            const SizedBox(height: FadeSpacing.md),
            Wrap(
                spacing: FadeSpacing.sm,
                runSpacing: FadeSpacing.sm,
                children: actions),
          ],
        ],
      ),
    );
  }
}

/// 6. Barber Row with quiet fade density bar and plain-language booking button.
class FadeBarberRow extends StatelessWidget {
  const FadeBarberRow({
    super.key,
    required this.shopName,
    required this.meta,
    required this.priceLabel,
    required this.nextOpenLabel,
    required this.bookedFraction,
    required this.onBook,
  });

  final String shopName;
  final String meta;
  final String priceLabel;
  final String nextOpenLabel;
  final double bookedFraction;
  final VoidCallback onBook;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    return Container(
      padding: const EdgeInsets.symmetric(vertical: FadeSpacing.md),
      decoration:
          BoxDecoration(border: Border(bottom: BorderSide(color: c.border))),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(shopName,
                        style: const TextStyle(
                            fontSize: 15, fontWeight: FontWeight.w700)),
                    Text(meta,
                        style: TextStyle(fontSize: 12, color: c.inkMuted)),
                  ],
                ),
              ),
              Text(priceLabel, style: FadeTypography.price(c.ink)),
            ],
          ),
          const SizedBox(height: FadeSpacing.sm),
          ClipRRect(
            borderRadius: FadeRadius.xs,
            child: SizedBox(
              height: 6,
              width: double.infinity,
              child: DecoratedBox(
                decoration: BoxDecoration(color: c.openSlot),
                child: FractionallySizedBox(
                  alignment: Alignment.centerLeft,
                  widthFactor: bookedFraction.clamp(0.0, 1.0),
                  child: DecoratedBox(
                    decoration: BoxDecoration(
                      gradient:
                          LinearGradient(colors: [c.bookedSlot, c.inkMuted]),
                    ),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: FadeSpacing.sm),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Next open: $nextOpenLabel',
                  style: const TextStyle(
                      fontSize: 12, fontWeight: FontWeight.w600)),
              FadeButton(label: 'Book $nextOpenLabel', onPressed: onBook),
            ],
          ),
        ],
      ),
    );
  }
}

/// 7. Bottom Navigation bar enforcing 48px+ targets and crisp top border.
class FadeNavBar extends StatelessWidget {
  const FadeNavBar({
    super.key,
    required this.currentIndex,
    required this.onTap,
    required this.items,
  });

  final int currentIndex;
  final ValueChanged<int> onTap;
  final List<NavigationDestination> items;

  @override
  Widget build(BuildContext context) {
    final c = context.fade;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: c.bg,
        border: Border(top: BorderSide(color: c.border)),
      ),
      child: NavigationBar(
        height: 64,
        backgroundColor: c.bg,
        indicatorColor: c.openSlot,
        selectedIndex: currentIndex,
        onDestinationSelected: onTap,
        destinations: items,
      ),
    );
  }
}

/// 8. Confirm Dialog (supports destructive oxblood action for cancel / no-show).
Future<bool> showFadeConfirmDialog(
  BuildContext context, {
  required String title,
  required String body,
  required String confirmLabel,
  String cancelLabel = 'Keep',
  bool destructive = false,
}) async {
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      shape: const RoundedRectangleBorder(borderRadius: FadeRadius.sm),
      title: Text(title),
      content: Text(body),
      actions: [
        FadeButton(
          label: cancelLabel,
          variant: FadeButtonVariant.secondary,
          onPressed: () => Navigator.pop(ctx, false),
        ),
        FadeButton(
          label: confirmLabel,
          variant: destructive
              ? FadeButtonVariant.danger
              : FadeButtonVariant.primary,
          onPressed: () => Navigator.pop(ctx, true),
        ),
      ],
    ),
  );
  return result == true;
}
