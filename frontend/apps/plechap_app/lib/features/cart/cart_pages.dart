import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../app/demo_data.dart';

/// Panier — reproduction de l'écran maquette (articles, livraison,
/// paiement, récapitulatif, bouton confirmer).
class CartPage extends StatefulWidget {
  const CartPage({super.key});

  @override
  State<CartPage> createState() => _CartPageState();
}

class _CartPageState extends State<CartPage> {
  final List<DemoProduct> _items = [demoProducts.first];
  String _deliverySlot = 'Cet après-midi';
  String _payment = 'T-Money';

  static const _deliveryFee = 1000;

  int get _subtotal => _items.fold(0, (sum, p) => sum + p.price);
  int get _total => _subtotal + _deliveryFee;

  String _fcfa(int v) =>
      '${v.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]} ')} FCFA';

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Panier'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: _items.isEmpty
          ? const PlechapEmptyState(
              icon: Icons.shopping_bag_outlined,
              title: 'Panier vide',
              message: 'Ajoutez des articles depuis le catalogue.',
              action: PlechapButton(
                label: 'Explorer',
                expand: false,
                onPressed: null,
              ),
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (final p in _items)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: PlechapCard(
                      padding: const EdgeInsets.all(14),
                      child: Row(
                        children: [
                          const PlechapImagePlaceholder(width: 56, height: 56),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  '${p.name} x1',
                                  style: AppTypography.bodyMedium().copyWith(
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                Text(
                                  shopByIdForCart(p.shopId)?.name ?? '',
                                  style: AppTypography.labelSmall(
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Text(
                            _fcfa(p.price),
                            style: AppTypography.bodyMedium().copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                // Livraison
                PlechapCard(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Livraison',
                        style: TextStyle(fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Face à la pharmacie du marché, portail bleu',
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 6,
                        children: [
                          PlechapChip(
                            label: 'Cet après-midi',
                            selected: _deliverySlot == 'Cet après-midi',
                            onTap: () => setState(
                              () => _deliverySlot = 'Cet après-midi',
                            ),
                          ),
                          PlechapChip(
                            label: 'Express',
                            selected: _deliverySlot == 'Express',
                            onTap: () =>
                                setState(() => _deliverySlot = 'Express'),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                // Paiement
                PlechapCard(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Padding(
                        padding: EdgeInsets.only(bottom: 8),
                        child: Text(
                          'Paiement',
                          style: TextStyle(fontWeight: FontWeight.w600),
                        ),
                      ),
                      Wrap(
                        spacing: 6,
                        children: [
                          for (final m in [
                            'T-Money',
                            'Flooz',
                            'Carte bancaire',
                            'À la livraison',
                          ])
                            PlechapChip(
                              label: m,
                              selected: _payment == m,
                              onTap: () => setState(() => _payment = m),
                            ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        'Argent gardé en séquestre jusqu’à la remise',
                        style: AppTypography.labelSmall(
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                // Récapitulatif
                PlechapCard(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    children: [
                      PlechapKeyValueRow(
                        label: 'Articles',
                        value: _fcfa(_subtotal),
                      ),
                      PlechapKeyValueRow(
                        label: 'Livraison',
                        value: _fcfa(_deliveryFee),
                      ),
                      const Divider(height: 16),
                      PlechapKeyValueRow(
                        label: 'Total',
                        value: _fcfa(_total),
                        emphasize: true,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                PlechapButton(
                  label: 'Confirmer la commande',
                  height: 52,
                  onPressed: () => context.push('/checkout/confirm'),
                ),
              ],
            ),
    );
  }
}

DemoShop? shopByIdForCart(String id) {
  for (final s in demoShops) {
    if (s.id == id) return s;
  }
  return null;
}

/// Adresses : liste + ajout.
class AddressesPage extends StatelessWidget {
  const AddressesPage({super.key});

  static const _addresses = [
    ('Domicile', 'Face à la pharmacie du marché, portail bleu', 'Principal'),
    ('Travail', 'Rue de la Paix, à côté de la banque Ecobank', null),
  ];

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mes adresses'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          for (final a in _addresses)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: PlechapCard(
                padding: const EdgeInsets.all(14),
                onTap: () => context.pop(),
                child: Row(
                  children: [
                    const Icon(Icons.place_outlined, color: AppColors.primary),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Text(
                                a.$1,
                                style: AppTypography.bodyMedium().copyWith(
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              if (a.$3 != null) ...[
                                const SizedBox(width: 8),
                                PlechapBadge(
                                  a.$3!,
                                  variant: PlechapBadgeVariant.ok,
                                ),
                              ],
                            ],
                          ),
                          Text(
                            a.$2,
                            style: AppTypography.labelSmall(
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Icon(
                      Icons.chevron_right,
                      color: AppColors.textSecondary,
                    ),
                  ],
                ),
              ),
            ),
          PlechapButton(
            label: 'Ajouter une adresse',
            variant: PlechapButtonVariant.outline,
            icon: Icons.add,
            onPressed: () => context.push('/addresses/new'),
          ),
        ],
      ),
    );
  }
}

/// Ajout d'adresse : libellé, rue, repère, quartier, GPS.
class AddAddressPage extends StatelessWidget {
  const AddAddressPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Nouvelle adresse'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapImagePlaceholder(
            height: 140,
            width: double.infinity,
            icon: Icons.map_outlined,
            label: 'Position sur la carte',
          ),
          const SizedBox(height: 16),
          const PlechapTextField(
            label: 'Libellé',
            hint: 'Ex. Domicile, Travail',
          ),
          const SizedBox(height: 14),
          const PlechapTextField(
            label: 'Adresse / repère',
            hint: 'Ex. Face à la pharmacie du marché',
            maxLines: 2,
          ),
          const SizedBox(height: 14),
          const PlechapTextField(label: 'Quartier', hint: 'Ex. Tokoin'),
          const SizedBox(height: 14),
          PlechapButton(label: 'Enregistrer', onPressed: () => context.pop()),
        ],
      ),
    );
  }
}

/// Modes de livraison.
class DeliveryOptionsPage extends StatelessWidget {
  const DeliveryOptionsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mode de livraison'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          _DeliveryOption(
            title: 'Cet après-midi',
            subtitle: 'Livraison standard · 1 000 FCFA',
            eta: '2 à 4 h',
            badge: 'Recommandé',
            onTap: () => context.pop(),
          ),
          const SizedBox(height: 10),
          _DeliveryOption(
            title: 'Express',
            subtitle: 'Livraison prioritaire · 1 500 FCFA',
            eta: '45 min à 1 h',
            onTap: () => context.pop(),
          ),
        ],
      ),
    );
  }
}

class _DeliveryOption extends StatelessWidget {
  const _DeliveryOption({
    required this.title,
    required this.subtitle,
    required this.eta,
    required this.onTap,
    this.badge,
  });

  final String title;
  final String subtitle;
  final String eta;
  final VoidCallback onTap;
  final String? badge;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(14),
      onTap: onTap,
      child: Row(
        children: [
          const Icon(
            Icons.delivery_dining_outlined,
            color: AppColors.primary,
            size: 28,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(
                      title,
                      style: AppTypography.bodyMedium().copyWith(
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    if (badge != null) ...[
                      const SizedBox(width: 8),
                      PlechapBadge(badge!, variant: PlechapBadgeVariant.info),
                    ],
                  ],
                ),
                Text(
                  subtitle,
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                ),
                Text(
                  eta,
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textSecondary),
        ],
      ),
    );
  }
}

/// Modes de paiement.
class PaymentMethodsPage extends StatelessWidget {
  const PaymentMethodsPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Mode de paiement'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        children: [
          const _PaymentTile(
            icon: Icons.phone_android,
            title: 'T-Money',
            subtitle: 'Mobile money Togo',
          ),
          const SizedBox(height: 10),
          const _PaymentTile(
            icon: Icons.account_balance_wallet_outlined,
            title: 'Flooz',
            subtitle: 'Mobile money Togocel',
          ),
          const SizedBox(height: 10),
          const _PaymentTile(
            icon: Icons.credit_card,
            title: 'Carte bancaire',
            subtitle: 'Visa / Mastercard',
          ),
          const SizedBox(height: 10),
          const _PaymentTile(
            icon: Icons.payments_outlined,
            title: 'À la livraison',
            subtitle: 'Espèces à la remise du colis',
          ),
        ],
      ),
    );
  }
}

class _PaymentTile extends StatelessWidget {
  const _PaymentTile({
    required this.icon,
    required this.title,
    required this.subtitle,
  });

  final IconData icon;
  final String title;
  final String subtitle;

  @override
  Widget build(BuildContext context) {
    return PlechapCard(
      padding: const EdgeInsets.all(14),
      onTap: () => context.pop(),
      child: Row(
        children: [
          Icon(icon, color: AppColors.primary, size: 26),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: AppTypography.bodyMedium().copyWith(
                    fontWeight: FontWeight.w600,
                  ),
                ),
                Text(
                  subtitle,
                  style: AppTypography.labelSmall(
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textSecondary),
        ],
      ),
    );
  }
}

/// Paiement Mobile Money : saisie numéro + opérateur.
class MobileMoneyPaymentPage extends StatelessWidget {
  const MobileMoneyPaymentPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Paiement Mobile Money'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapDarkCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Montant à payer',
                  style: TextStyle(
                    color: AppColors.textOnDarkMuted,
                    fontSize: 13,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  '13 500 FCFA',
                  style: TextStyle(fontSize: 26, fontWeight: FontWeight.w700),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const PlechapTextField(
            label: 'Numéro Mobile Money',
            hint: 'Ex. 90 00 00 00',
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: 14),
          const PlechapTextField(label: 'Opérateur', hint: 'T-Money ou Flooz'),
          const SizedBox(height: 20),
          PlechapButton(
            label: 'Payer 13 500 FCFA',
            onPressed: () => context.push('/checkout/confirm'),
          ),
        ],
      ),
    );
  }
}

/// Paiement carte bancaire.
class CardPaymentPage extends StatelessWidget {
  const CardPaymentPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Paiement par carte'),
        automaticallyImplyLeading: true,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const PlechapTextField(
            label: 'Numéro de carte',
            hint: '4242 4242 4242 4242',
            keyboardType: TextInputType.number,
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: PlechapTextField(label: 'Expiration', hint: 'MM/AA'),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: PlechapTextField(
                  label: 'CVV',
                  hint: '123',
                  keyboardType: TextInputType.number,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const PlechapTextField(label: 'Titulaire', hint: 'Nom sur la carte'),
          const SizedBox(height: 20),
          PlechapButton(
            label: 'Payer 13 500 FCFA',
            onPressed: () => context.push('/checkout/confirm'),
          ),
        ],
      ),
    );
  }
}

/// Confirmation de commande.
class OrderConfirmationPage extends StatelessWidget {
  const OrderConfirmationPage({super.key});

  @override
  Widget build(BuildContext context) {
    return PlechapScreen(
      header: AppBar(
        title: const Text('Commande confirmée'),
        automaticallyImplyLeading: false,
        backgroundColor: Colors.transparent,
        foregroundColor: AppColors.ink,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapCard(
            child: Column(
              children: [
                const Icon(
                  Icons.check_circle,
                  size: 56,
                  color: AppColors.success,
                ),
                const SizedBox(height: 12),
                Text(
                  'Merci pour votre commande !',
                  style: AppTypography.headlineMedium(),
                ),
                const SizedBox(height: 6),
                Text(
                  'Référence : PC-000128',
                  style: AppTypography.bodyMedium(
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Code de suivi : PLC-7F3K',
                  style: AppTypography.bodyMedium(color: AppColors.primary),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const PlechapCard(
            child: Column(
              children: [
                PlechapKeyValueRow(label: 'Articles', value: '12 500 FCFA'),
                PlechapKeyValueRow(label: 'Livraison', value: '1 000 FCFA'),
                Divider(height: 16),
                PlechapKeyValueRow(
                  label: 'Total payé',
                  value: '13 500 FCFA',
                  emphasize: true,
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          PlechapButton(
            label: 'Suivre ma commande',
            onPressed: () => context.go('/orders'),
          ),
          const SizedBox(height: 10),
          PlechapButton(
            label: 'Retour à l\'accueil',
            variant: PlechapButtonVariant.outline,
            onPressed: () => context.go('/home'),
          ),
        ],
      ),
    );
  }
}
