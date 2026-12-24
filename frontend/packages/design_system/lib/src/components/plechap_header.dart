import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_typography.dart';
import 'plechap_avatar.dart';

/// En-tête sombre des applications mobiles : avatar + « Bon retour ! » +
/// rôle, cloche de notifications avec point orange.
class PlechapAppHeader extends StatelessWidget {
  const PlechapAppHeader({
    super.key,
    required this.greetingName,
    required this.roleLabel,
    this.onNotificationsTap,
    this.trailing,
  });

  final String greetingName;
  final String roleLabel;
  final VoidCallback? onNotificationsTap;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: const BoxDecoration(
        color: AppColors.darkCard,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(20)),
      ),
      child: Row(
        children: [
          PlechapAvatar(
            initials: greetingName.isNotEmpty
                ? greetingName[0].toUpperCase()
                : 'P',
            dark: true,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Bon retour !',
                  style: AppTypography.bodyLarge(
                    color: AppColors.white,
                  ).copyWith(fontWeight: FontWeight.w700, fontSize: 15),
                ),
                Text(
                  '$greetingName · $roleLabel',
                  style: AppTypography.labelSmall(color: AppColors.textOnDark),
                ),
              ],
            ),
          ),
          ?trailing,
          _NotificationBell(onTap: onNotificationsTap),
        ],
      ),
    );
  }
}

class _NotificationBell extends StatelessWidget {
  const _NotificationBell({this.onTap});

  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      customBorder: const CircleBorder(),
      child: Container(
        width: 40,
        height: 40,
        decoration: const BoxDecoration(
          color: AppColors.white,
          shape: BoxShape.circle,
        ),
        child: Stack(
          alignment: Alignment.center,
          children: [
            const Icon(
              Icons.notifications_none,
              size: 20,
              color: AppColors.ink,
            ),
            Positioned(
              top: 9,
              right: 10,
              child: Container(
                width: 9,
                height: 9,
                decoration: BoxDecoration(
                  color: AppColors.primary,
                  shape: BoxShape.circle,
                  border: Border.all(color: AppColors.white, width: 2),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
