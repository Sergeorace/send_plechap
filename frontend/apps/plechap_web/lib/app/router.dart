import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_features/plechap_features.dart';

import '../features/admin/admin_pages.dart';
import '../features/client/client_pages.dart';
import '../features/merchant/merchant_pages.dart';
import '../features/public_site/public_site.dart';

/// Routes du site web Pléchap : vitrine publique, espace client,
/// espace commerçant et administration.
final GoRouter webRouter = GoRouter(
  initialLocation: '/',
  routes: [
    // --- Site vitrine public ---
    GoRoute(path: '/', builder: (_, _) => const LandingPage()),
    GoRoute(path: '/about', builder: (_, _) => const AboutPage()),
    GoRoute(
      path: '/shops',
      builder: (_, s) => ShopsListPage(query: s.uri.queryParameters['q']),
    ),
    GoRoute(
      path: '/catalog',
      builder: (_, s) => CatalogPage(
        category: s.uri.queryParameters['cat'],
        query: s.uri.queryParameters['q'],
      ),
    ),
    GoRoute(
      path: '/product/:id',
      builder: (_, s) => ProductPage(id: s.pathParameters['id']!),
    ),
    GoRoute(
      path: '/shop/:id',
      builder: (_, s) => ShopPage(id: s.pathParameters['id']!),
    ),
    GoRoute(path: '/how-it-works', builder: (_, _) => const HowItWorksPage()),
    GoRoute(path: '/delivery', builder: (_, _) => const DeliveryPage()),
    GoRoute(path: '/faq', builder: (_, _) => const FaqPage()),
    GoRoute(path: '/contact', builder: (_, _) => const ContactPage()),
    GoRoute(
      path: '/legal/:slug',
      builder: (_, s) => LegalPage(slug: s.pathParameters['slug']!),
    ),
    GoRoute(path: '/download', builder: (_, _) => const DownloadPage()),

    // --- Authentification (partagée avec les apps) ---
    GoRoute(path: '/login', builder: (_, _) => const LoginPage()),
    GoRoute(path: '/register', builder: (_, _) => const RegisterPage()),
    GoRoute(
      path: '/register/client',
      builder: (_, _) => const RegisterClientPage(),
    ),
    GoRoute(
      path: '/register/merchant',
      builder: (_, _) => const RegisterMerchantPage(),
    ),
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

    // --- Panier public (version web simplifiée) ---
    GoRoute(path: '/cart', builder: (_, _) => const _WebCartPage()),

    // --- Espace client Web ---
    GoRoute(path: '/client', builder: (_, _) => const ClientDashboard()),
    GoRoute(
      path: '/client/orders',
      builder: (_, _) => const ClientOrdersPage(),
    ),
    GoRoute(
      path: '/client/orders/:ref',
      builder: (_, s) =>
          ClientOrderDetailPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(
      path: '/client/tracking',
      builder: (_, _) => const ClientTrackingPage(),
    ),
    GoRoute(
      path: '/client/addresses',
      builder: (_, _) => const ClientAddressesPage(),
    ),
    GoRoute(
      path: '/client/wallet',
      builder: (_, _) => const ClientWalletPage(),
    ),
    GoRoute(
      path: '/client/transactions',
      builder: (_, _) => const ClientTransactionsPage(),
    ),
    GoRoute(
      path: '/client/favorites',
      builder: (_, _) => const ClientFavoritesPage(),
    ),
    GoRoute(
      path: '/client/reviews',
      builder: (_, _) => const ClientReviewsPage(),
    ),
    GoRoute(
      path: '/client/notifications',
      builder: (_, _) => const ClientNotificationsPage(),
    ),
    GoRoute(path: '/client/help', builder: (_, _) => const ClientHelpPage()),
    GoRoute(
      path: '/client/settings',
      builder: (_, _) => const ClientSettingsPage(),
    ),
    GoRoute(
      path: '/client/security',
      builder: (_, _) => const ClientSecurityPage(),
    ),
    GoRoute(
      path: '/client/profile',
      builder: (_, _) => const ClientProfilePage(),
    ),

    // --- Espace commerçant ---
    GoRoute(path: '/merchant', builder: (_, _) => const MerchantDashboard()),
    GoRoute(
      path: '/merchant/stats',
      builder: (_, _) => const MerchantStatsPage(),
    ),
    GoRoute(
      path: '/merchant/orders',
      builder: (_, _) => const MerchantOrdersPage(),
    ),
    GoRoute(
      path: '/merchant/orders/manual',
      builder: (_, _) => const MerchantManualOrderPage(),
    ),
    GoRoute(
      path: '/merchant/orders/:ref',
      builder: (_, s) =>
          MerchantOrderDetailPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(
      path: '/merchant/products',
      builder: (_, _) => const MerchantProductsPage(),
    ),
    GoRoute(
      path: '/merchant/products/new',
      builder: (_, _) => const MerchantProductFormPage(),
    ),
    GoRoute(
      path: '/merchant/shop',
      builder: (_, _) => const MerchantShopPage(),
    ),
    GoRoute(
      path: '/merchant/finances',
      builder: (_, _) => const MerchantFinancesPage(),
    ),
    GoRoute(
      path: '/merchant/subscription',
      builder: (_, _) => const MerchantSubscriptionPage(),
    ),
    GoRoute(
      path: '/merchant/support',
      builder: (_, _) => const MerchantSupportPage(),
    ),
    GoRoute(
      path: '/merchant/settings',
      builder: (_, _) => const MerchantSettingsPage(),
    ),

    // --- Administration ---
    GoRoute(path: '/admin', builder: (_, _) => const AdminDashboard()),
    GoRoute(path: '/admin/map', builder: (_, _) => const AdminLiveMapPage()),
    GoRoute(path: '/admin/stats', builder: (_, _) => const AdminStatsPage()),
    GoRoute(path: '/admin/orders', builder: (_, _) => const AdminOrdersPage()),
    GoRoute(
      path: '/admin/deliveries',
      builder: (_, _) => const AdminDeliveriesPage(),
    ),
    GoRoute(
      path: '/admin/merchants',
      builder: (_, _) => const AdminMerchantsPage(),
    ),
    GoRoute(
      path: '/admin/merchants/validation',
      builder: (_, _) => const AdminMerchantsValidationPage(),
    ),
    GoRoute(path: '/admin/shops', builder: (_, _) => const AdminShopsPage()),
    GoRoute(
      path: '/admin/couriers',
      builder: (_, _) => const AdminCouriersPage(),
    ),
    GoRoute(
      path: '/admin/products',
      builder: (_, _) => const AdminProductsPage(),
    ),
    GoRoute(path: '/admin/users', builder: (_, _) => const AdminUsersPage()),
    GoRoute(path: '/admin/roles', builder: (_, _) => const AdminRolesPage()),
    GoRoute(
      path: '/admin/payments',
      builder: (_, _) => const AdminPaymentsPage(),
    ),
    GoRoute(
      path: '/admin/wallets',
      builder: (_, _) => const AdminWalletsPage(),
    ),
    GoRoute(
      path: '/admin/withdrawals',
      builder: (_, _) => const AdminWithdrawalsPage(),
    ),
    GoRoute(
      path: '/admin/subscriptions',
      builder: (_, _) => const AdminSubscriptionsPage(),
    ),
    GoRoute(
      path: '/admin/invoices',
      builder: (_, _) => const AdminInvoicesPage(),
    ),
    GoRoute(
      path: '/admin/reports',
      builder: (_, _) => const AdminReportsPage(),
    ),
    GoRoute(
      path: '/admin/complaints',
      builder: (_, _) => const AdminComplaintsPage(),
    ),
    GoRoute(
      path: '/admin/tickets',
      builder: (_, _) => const AdminTicketsPage(),
    ),
    GoRoute(
      path: '/admin/reviews',
      builder: (_, _) => const AdminReviewsPage(),
    ),
    GoRoute(
      path: '/admin/notifications',
      builder: (_, _) => const AdminNotificationsPage(),
    ),
    GoRoute(
      path: '/admin/content',
      builder: (_, _) => const AdminContentPage(),
    ),
    GoRoute(
      path: '/admin/activity',
      builder: (_, _) => const AdminActivityPage(),
    ),
    GoRoute(
      path: '/admin/settings',
      builder: (_, _) => const AdminSettingsPage(),
    ),
  ],
  errorBuilder: (_, _) => const NotFoundPage(),
);

/// Panier web simplifié (réutilise le design system).
class _WebCartPage extends StatelessWidget {
  const _WebCartPage();

  @override
  Widget build(BuildContext context) {
    return PublicPage(
      title: 'Panier',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Votre panier', style: AppTypography.headlineMedium()),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(
                  label: 'Robe en wax · Kossi Mode',
                  value: '12 500 FCFA',
                ),
                PlechapKeyValueRow(label: 'Livraison', value: '1 000 FCFA'),
                PlechapKeyValueRow(
                  label: 'Total',
                  value: '13 500 FCFA',
                  emphasize: true,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              PlechapButton(
                label: 'Passer commande',
                expand: false,
                onPressed: () => context.go('/client/orders'),
              ),
              const SizedBox(width: 10),
              PlechapButton(
                label: 'Continuer mes achats',
                expand: false,
                variant: PlechapButtonVariant.outline,
                onPressed: () => context.go('/catalog'),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
