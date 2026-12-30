import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Connexion : téléphone ou email + mot de passe.
class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _identifier = TextEditingController();
  final _password = TextEditingController();
  bool _loading = false;
  String? _error;

  void _submit() {
    if (_identifier.text.trim().isEmpty || _password.text.isEmpty) {
      setState(
        () =>
            _error = 'Renseignez votre numéro ou email et votre mot de passe.',
      );
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    // TODO(auth): appel API /api/v1/auth/login — démo : navigation directe.
    Future.delayed(const Duration(milliseconds: 600), () {
      if (mounted) context.go('/home');
    });
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Connexion',
      subtitle: 'Accédez à votre espace Pléchap',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          PlechapTextField(
            controller: _identifier,
            label: 'Téléphone ou email',
            hint: 'Ex. 90 00 00 00 ou nom@exemple.com',
            prefixIcon: Icons.person_outline,
            keyboardType: TextInputType.emailAddress,
            errorText: _error != null && _identifier.text.isEmpty
                ? _error
                : null,
          ),
          const SizedBox(height: 14),
          PlechapTextField(
            controller: _password,
            label: 'Mot de passe',
            hint: 'Votre mot de passe',
            prefixIcon: Icons.lock_outline,
            obscureText: true,
          ),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(
              onPressed: () => context.push('/forgot-password'),
              child: Text(
                'Mot de passe oublié ?',
                style: AppTypography.labelSmall(color: AppColors.primary),
              ),
            ),
          ),
          const SizedBox(height: 8),
          PlechapButton(
            label: 'Se connecter',
            isLoading: _loading,
            onPressed: _submit,
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                'Pas encore de compte ?',
                style: AppTypography.bodyMedium(color: AppColors.textSecondary),
              ),
              TextButton(
                onPressed: () => context.push('/register'),
                child: Text(
                  'Créer un compte',
                  style: AppTypography.labelLarge(color: AppColors.primary),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
