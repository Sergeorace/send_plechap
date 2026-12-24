import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Mot de passe oublié : saisie du téléphone.
class ForgotPasswordPage extends StatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  State<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends State<ForgotPasswordPage> {
  final _phone = TextEditingController();
  bool _sent = false;

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Mot de passe oublié',
      subtitle: _sent
          ? 'Un code de récupération a été envoyé au ${_phone.text}.'
          : 'Renseignez votre numéro pour recevoir un code de récupération.',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapTextField(
            controller: _phone,
            label: 'Numéro de téléphone',
            hint: 'Ex. 90 00 00 00',
            prefixIcon: Icons.phone_outlined,
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: 20),
          PlechapButton(
            label: _sent ? 'Saisir le code' : 'Envoyer le code',
            onPressed: () {
              if (_phone.text.trim().isEmpty) return;
              setState(() => _sent = true);
            },
          ),
          if (_sent) ...[
            const SizedBox(height: 12),
            PlechapButton(
              label: 'Continuer',
              variant: PlechapButtonVariant.outline,
              onPressed: () => context.push('/reset-password'),
            ),
          ],
        ],
      ),
    );
  }
}
