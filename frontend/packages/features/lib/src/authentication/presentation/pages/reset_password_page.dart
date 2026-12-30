import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Réinitialisation du mot de passe : code + nouveau mot de passe.
class ResetPasswordPage extends StatefulWidget {
  const ResetPasswordPage({super.key});

  @override
  State<ResetPasswordPage> createState() => _ResetPasswordPageState();
}

class _ResetPasswordPageState extends State<ResetPasswordPage> {
  final _code = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  String? _error;

  void _submit() {
    if (_code.text.trim().isEmpty) {
      setState(() => _error = 'Renseignez le code de récupération.');
      return;
    }
    if (_password.text.length < 8) {
      setState(
        () => _error = 'Le mot de passe doit contenir au moins 8 caractères.',
      );
      return;
    }
    if (_password.text != _confirm.text) {
      setState(() => _error = 'Les deux mots de passe ne correspondent pas.');
      return;
    }
    // TODO(auth): POST /api/v1/auth/password/reset — démo.
    context.go('/login');
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Nouveau mot de passe',
      subtitle: 'Choisissez un mot de passe sécurisé',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapTextField(
            controller: _code,
            label: 'Code de récupération',
            hint: 'Code reçu par SMS',
            keyboardType: TextInputType.number,
          ),
          const SizedBox(height: 14),
          PlechapTextField(
            controller: _password,
            label: 'Nouveau mot de passe',
            obscureText: true,
          ),
          const SizedBox(height: 14),
          PlechapTextField(
            controller: _confirm,
            label: 'Confirmer le mot de passe',
            obscureText: true,
            errorText: _error,
          ),
          const SizedBox(height: 20),
          PlechapButton(label: 'Réinitialiser', onPressed: _submit),
        ],
      ),
    );
  }
}
