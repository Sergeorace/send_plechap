import 'package:go_router/go_router.dart';
import 'package:plechap_features/plechap_features.dart';

import '../features/account/account_pages.dart';
import '../features/earnings/earnings_pages.dart';
import '../features/missions/courier_dashboard_page.dart';
import '../features/missions/mission_pages.dart';

/// Routes de l'application livreur.
final GoRouter courierRouter = GoRouter(
  initialLocation: '/welcome',
  routes: [
    // --- Authentification (package features) ---
    GoRoute(path: '/welcome', builder: (_, _) => const WelcomePage()),
    GoRoute(path: '/login', builder: (_, _) => const LoginPage()),
    GoRoute(path: '/register', builder: (_, _) => const RegisterPage()),
    GoRoute(
      path: '/register/courier',
      builder: (_, _) => const RegisterCourierPage(),
    ),
    GoRoute(path: '/otp', builder: (_, _) => const OtpPage()),
    GoRoute(
      path: '/forgot-password',
      builder: (_, _) => const ForgotPasswordPage(),
    ),
    GoRoute(
      path: '/reset-password',
      builder: (_, _) => const ResetPasswordPage(),
    ),
    GoRoute(
      path: '/account-created',
      builder: (_, _) => const AccountCreatedPage(),
    ),
    GoRoute(
      path: '/account-status',
      builder: (_, s) => AccountStatusPage(
        status: s.uri.queryParameters['status'] ?? 'pending',
      ),
    ),
    GoRoute(
      path: '/courier-documents',
      builder: (_, _) => const CourierDocumentsPage(),
    ),

    // --- Espace livreur ---
    GoRoute(path: '/home', builder: (_, _) => const CourierDashboardPage()),
    GoRoute(path: '/missions', builder: (_, _) => const MissionsPage()),
    GoRoute(
      path: '/mission/:id',
      builder: (_, s) => MissionDetailPage(id: s.pathParameters['id']!),
    ),
    GoRoute(
      path: '/mission/:id/active',
      builder: (_, s) => ActiveMissionPage(id: s.pathParameters['id']!),
    ),
    GoRoute(path: '/earnings', builder: (_, _) => const EarningsPage()),
    GoRoute(
      path: '/earnings/history',
      builder: (_, _) => const EarningsHistoryPage(),
    ),
    GoRoute(
      path: '/earnings/withdraw',
      builder: (_, _) => const WithdrawPage(),
    ),
    GoRoute(path: '/earnings/pass', builder: (_, _) => const PassPage()),
    GoRoute(
      path: '/earnings/:ref',
      builder: (_, s) => EarningDetailPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(path: '/account', builder: (_, _) => const CourierAccountPage()),
    GoRoute(
      path: '/account/profile',
      builder: (_, _) => const CourierProfilePage(),
    ),
    GoRoute(
      path: '/account/documents',
      builder: (_, _) => const CourierDocsPage(),
    ),
    GoRoute(
      path: '/account/status',
      builder: (_, _) => const CourierStatusPage(),
    ),
    GoRoute(
      path: '/account/notifications',
      builder: (_, _) => const CourierNotificationsPage(),
    ),
    GoRoute(
      path: '/account/zones',
      builder: (_, _) => const CourierZonesPage(),
    ),
    GoRoute(
      path: '/account/preferences',
      builder: (_, _) => const CourierPreferencesPage(),
    ),
    GoRoute(
      path: '/account/support',
      builder: (_, _) => const CourierSupportPage(),
    ),
  ],
);
