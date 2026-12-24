import 'package:go_router/go_router.dart';
import 'package:plechap_features/plechap_features.dart';

import '../features/account/account_pages.dart';
import '../features/cart/cart_pages.dart';
import '../features/discovery/discovery_pages.dart';
import '../features/discovery/shop_product_pages.dart';
import '../features/orders/order_pages.dart';

/// Routes de l'application mobile client.
final GoRouter appRouter = GoRouter(
  initialLocation: '/welcome',
  routes: [
    // --- Authentification (package features) ---
    GoRoute(path: '/welcome', builder: (_, _) => const WelcomePage()),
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
      builder: (_, state) => AccountStatusPage(
        status: state.uri.queryParameters['status'] ?? 'pending',
      ),
    ),
    GoRoute(
      path: '/courier-documents',
      builder: (_, _) => const CourierDocumentsPage(),
    ),

    // --- Découverte ---
    GoRoute(path: '/home', builder: (_, _) => const HomePage()),
    GoRoute(path: '/search', builder: (_, _) => const SearchPage()),
    GoRoute(path: '/categories', builder: (_, _) => const CategoriesPage()),
    GoRoute(
      path: '/category/:category',
      builder: (_, s) =>
          CategoryProductsPage(category: s.pathParameters['category']!),
    ),
    GoRoute(path: '/shops', builder: (_, _) => const ShopsPage()),
    GoRoute(
      path: '/shop/:id',
      builder: (_, s) => ShopDetailPage(shopId: s.pathParameters['id']!),
    ),
    GoRoute(
      path: '/product/:id',
      builder: (_, s) => ProductDetailPage(productId: s.pathParameters['id']!),
    ),
    GoRoute(path: '/favorites', builder: (_, _) => const FavoritesPage()),

    // --- Panier & paiement ---
    GoRoute(path: '/cart', builder: (_, _) => const CartPage()),
    GoRoute(path: '/addresses', builder: (_, _) => const AddressesPage()),
    GoRoute(path: '/addresses/new', builder: (_, _) => const AddAddressPage()),
    GoRoute(
      path: '/delivery-options',
      builder: (_, _) => const DeliveryOptionsPage(),
    ),
    GoRoute(
      path: '/payment-methods',
      builder: (_, _) => const PaymentMethodsPage(),
    ),
    GoRoute(
      path: '/payment/mobile-money',
      builder: (_, _) => const MobileMoneyPaymentPage(),
    ),
    GoRoute(path: '/payment/card', builder: (_, _) => const CardPaymentPage()),
    GoRoute(
      path: '/checkout/confirm',
      builder: (_, _) => const OrderConfirmationPage(),
    ),

    // --- Commandes & livraison ---
    GoRoute(path: '/orders', builder: (_, _) => const OrdersPage()),
    GoRoute(
      path: '/order/:ref',
      builder: (_, s) => OrderDetailPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(
      path: '/order/:ref/tracking',
      builder: (_, s) => OrderTrackingPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(
      path: '/order/:ref/review',
      builder: (_, s) => OrderReviewPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(
      path: '/order/:ref/cancel',
      builder: (_, s) => CancelOrderPage(reference: s.pathParameters['ref']!),
    ),
    GoRoute(
      path: '/track/:code',
      builder: (_, s) =>
          OrderTrackingPage(reference: s.pathParameters['code']!),
    ),

    // --- Compte ---
    GoRoute(path: '/account', builder: (_, _) => const AccountPage()),
    GoRoute(path: '/profile/edit', builder: (_, _) => const EditProfilePage()),
    GoRoute(path: '/wallet', builder: (_, _) => const WalletPage()),
    GoRoute(
      path: '/wallet/recharge',
      builder: (_, _) => const WalletRechargePage(),
    ),
    GoRoute(path: '/transactions', builder: (_, _) => const TransactionsPage()),
    GoRoute(path: '/reviews', builder: (_, _) => const MyReviewsPage()),
    GoRoute(
      path: '/notifications',
      builder: (_, _) => const NotificationsPage(),
    ),
    GoRoute(path: '/help', builder: (_, _) => const HelpPage()),
    GoRoute(path: '/complaints', builder: (_, _) => const ComplaintsPage()),
    GoRoute(
      path: '/complaints/new',
      builder: (_, _) => const NewComplaintPage(),
    ),
    GoRoute(
      path: '/complaints/:id',
      builder: (_, s) => ComplaintDetailPage(id: s.pathParameters['id']!),
    ),
    GoRoute(path: '/security', builder: (_, _) => const SecurityPage()),
    GoRoute(path: '/preferences', builder: (_, _) => const PreferencesPage()),
  ],
);
