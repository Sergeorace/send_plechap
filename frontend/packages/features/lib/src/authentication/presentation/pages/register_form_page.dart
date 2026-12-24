import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Formulaire d'inscription paramétrable par rôle.
/// [extraFields] ajoute les champs spécifiques (boutique, documents…).
class RegisterFormPage extends StatefulWidget {
  const RegisterFormPage({
    super.key,
    required this.roleTitle,
    required this.fields,
    this.successRoute = '/otp',
  });

  final String roleTitle;
  final List<RegisterField> fields;
  final String successRoute;

  @override
  State<RegisterFormPage> createState() => _RegisterFormPageState();
}

class RegisterField {
  const RegisterField({
    required this.key,
    required this.label,
    this.hint,
    this.keyboardType,
    this.obscure = false,
    this.required = true,
  });

  final String key;
  final String label;
  final String? hint;
  final TextInputType? keyboardType;
  final bool obscure;
  final bool required;
}

class _RegisterFormPageState extends State<RegisterFormPage> {
  final _controllers = <String, TextEditingController>{};
  final _errors = <String, String>{};
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    for (final f in widget.fields) {
      _controllers[f.key] = TextEditingController();
    }
  }

  @override
  void dispose() {
    for (final c in _controllers.values) {
      c.dispose();
    }
    super.dispose();
  }

  void _submit() {
    final errors = <String, String>{};
    for (final f in widget.fields) {
      if (f.required && (_controllers[f.key]!.text.trim().isEmpty)) {
        errors[f.key] = '${f.label} est requis.';
      }
    }
    if (errors.isNotEmpty) {
      setState(
        () => _errors
          ..clear()
          ..addAll(errors),
      );
      return;
    }
    setState(() {
      _errors.clear();
      _loading = true;
    });
    // TODO(auth): POST /api/v1/auth/register — démo.
    Future.delayed(const Duration(milliseconds: 600), () {
      if (mounted) context.push(widget.successRoute);
    });
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Inscription ${widget.roleTitle}',
      subtitle: 'Renseignez vos informations pour créer votre compte',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          for (final f in widget.fields) ...[
            PlechapTextField(
              controller: _controllers[f.key],
              label: f.label,
              hint: f.hint,
              keyboardType:
                  f.keyboardType ??
                  (f.obscure
                      ? TextInputType.visiblePassword
                      : TextInputType.text),
              obscureText: f.obscure,
              errorText: _errors[f.key],
            ),
            const SizedBox(height: 14),
          ],
          PlechapButton(
            label: 'Continuer',
            isLoading: _loading,
            onPressed: _submit,
          ),
          const SizedBox(height: 12),
          TextButton(
            onPressed: () => context.pop(),
            child: Text(
              'Retour au choix du compte',
              style: AppTypography.labelSmall(color: AppColors.primary),
            ),
          ),
        ],
      ),
    );
  }
}
