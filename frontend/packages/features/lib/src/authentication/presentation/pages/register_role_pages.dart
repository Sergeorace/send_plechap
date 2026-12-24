import 'package:material_ui/material_ui.dart';

import 'register_form_page.dart';

/// Écrans d'inscription par rôle — assemblés depuis RegisterFormPage.
class RegisterClientPage extends StatelessWidget {
  const RegisterClientPage({super.key});

  @override
  Widget build(BuildContext context) {
    return const RegisterFormPage(
      roleTitle: 'client',
      fields: [
        RegisterField(
          key: 'name',
          label: 'Nom complet',
          hint: 'Ex. Afi Mensah',
        ),
        RegisterField(
          key: 'phone',
          label: 'Téléphone',
          hint: 'Ex. 90 00 00 00',
          keyboardType: TextInputType.phone,
        ),
        RegisterField(
          key: 'email',
          label: 'Email',
          hint: 'nom@exemple.com',
          keyboardType: TextInputType.emailAddress,
        ),
        RegisterField(key: 'password', label: 'Mot de passe', obscure: true),
      ],
    );
  }
}

class RegisterMerchantPage extends StatelessWidget {
  const RegisterMerchantPage({super.key});

  @override
  Widget build(BuildContext context) {
    return const RegisterFormPage(
      roleTitle: 'commerçant',
      fields: [
        RegisterField(
          key: 'name',
          label: 'Nom complet',
          hint: 'Ex. Kossi Agbeko',
        ),
        RegisterField(
          key: 'phone',
          label: 'Téléphone',
          hint: 'Ex. 90 00 00 00',
          keyboardType: TextInputType.phone,
        ),
        RegisterField(
          key: 'email',
          label: 'Email',
          hint: 'nom@exemple.com',
          keyboardType: TextInputType.emailAddress,
        ),
        RegisterField(
          key: 'shop',
          label: 'Nom de la boutique',
          hint: 'Ex. Kossi Mode',
        ),
        RegisterField(key: 'quarter', label: 'Quartier', hint: 'Ex. Tokoin'),
        RegisterField(key: 'password', label: 'Mot de passe', obscure: true),
      ],
    );
  }
}

class RegisterCourierPage extends StatelessWidget {
  const RegisterCourierPage({super.key});

  @override
  Widget build(BuildContext context) {
    return const RegisterFormPage(
      roleTitle: 'livreur',
      fields: [
        RegisterField(
          key: 'name',
          label: 'Nom complet',
          hint: 'Ex. Yao Mensah',
        ),
        RegisterField(
          key: 'phone',
          label: 'Téléphone',
          hint: 'Ex. 90 00 00 00',
          keyboardType: TextInputType.phone,
        ),
        RegisterField(
          key: 'email',
          label: 'Email',
          hint: 'nom@exemple.com',
          keyboardType: TextInputType.emailAddress,
        ),
        RegisterField(
          key: 'vehicle',
          label: 'Moyen de transport',
          hint: 'Ex. Moto, vélo, voiture',
        ),
        RegisterField(
          key: 'plate',
          label: 'Immatriculation (si applicable)',
          required: false,
        ),
        RegisterField(key: 'password', label: 'Mot de passe', obscure: true),
      ],
      successRoute: '/register/courier/documents',
    );
  }
}
