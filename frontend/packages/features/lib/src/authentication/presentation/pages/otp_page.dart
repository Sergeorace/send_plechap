import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../widgets/auth_scaffold.dart';

/// Vérification OTP : saisie du code à 6 chiffres reçu par SMS.
class OtpPage extends StatefulWidget {
  const OtpPage({super.key});

  @override
  State<OtpPage> createState() => _OtpPageState();
}

class _OtpPageState extends State<OtpPage> {
  final _code = TextEditingController();
  bool _loading = false;

  void _submit() {
    if (_code.text.trim().length < 4) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Renseignez le code reçu par SMS.')),
      );
      return;
    }
    setState(() => _loading = true);
    // TODO(auth): POST /api/v1/auth/otp/verify — démo.
    Future.delayed(const Duration(milliseconds: 600), () {
      if (mounted) context.go('/account-created');
    });
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: 'Vérification',
      subtitle: 'Saisissez le code à 6 chiffres envoyé au 90 00 00 00',
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          TextField(
            controller: _code,
            keyboardType: TextInputType.number,
            maxLength: 6,
            textAlign: TextAlign.center,
            style: AppTypography.displaySmall().copyWith(
              fontSize: 28,
              letterSpacing: 12,
            ),
            decoration: InputDecoration(
              counterText: '',
              filled: true,
              fillColor: AppColors.white,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: AppColors.borderStrong),
              ),
            ),
          ),
          const SizedBox(height: 8),
          TextButton(
            onPressed: () => context.push('/otp/resend'),
            child: Text(
              'Renvoyer le code',
              style: AppTypography.labelSmall(color: AppColors.primary),
            ),
          ),
          const SizedBox(height: 12),
          PlechapButton(
            label: 'Vérifier',
            isLoading: _loading,
            onPressed: _submit,
          ),
        ],
      ),
    );
  }
}
