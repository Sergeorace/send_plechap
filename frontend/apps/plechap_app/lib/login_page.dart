import 'package:material_ui/material_ui.dart';

import 'api.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final ApiClient _api = ApiClient();
  final TextEditingController _phone = TextEditingController();
  final TextEditingController _code = TextEditingController();
  String _step = 'request';
  String? _error;

  @override
  void dispose() {
    _phone.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _requestOtp() async {
    setState(() => _error = null);
    try {
      await _api.requestOtp(_phone.text.trim());
      setState(() => _step = 'code');
    } catch (error) {
      setState(() => _error = error.toString());
    }
  }

  Future<void> _verify() async {
    setState(() => _error = null);
    try {
      final data = await _api.verifyOtp(_phone.text.trim(), _code.text.trim());
      if (!mounted) return;
      final user = data['user'];
      final name = user is Map<String, dynamic> ? (user['name'] ?? 'Client') : 'Client';
      showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: Text('Bienvenue $name'),
          content: const Text('Connexion réussie. Le jeton est utilisé pour cet appel ; l’application mobile le conservera via SecureStorage.'),
          actions: [TextButton(onPressed: () => Navigator.pop(context), child: const Text('OK'))],
        ),
      );
    } catch (error) {
      setState(() => _error = error.toString());
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Connexion')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          TextField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(
              labelText: 'Numéro de téléphone',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),
          if (_step == 'code') ...[
            TextField(
              controller: _code,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(
                labelText: 'Code reçu par SMS',
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 16),
          ],
          if (_error != null) ...[
            Text(_error!, style: const TextStyle(color: Colors.red)),
            const SizedBox(height: 12),
          ],
          FilledButton(
            onPressed: _step == 'request' ? _requestOtp : _verify,
            child: Text(_step == 'request' ? 'Recevoir le code' : 'Se connecter'),
          ),
          if (_step == 'code')
            TextButton(onPressed: () => setState(() => _step = 'request'), child: const Text('Changer de numéro')),
          const SizedBox(height: 24),
          const Text(
            'Le code est envoyé par SMS. En environnement de test, configurez l’agrégateur SMS (clé API) avant de demander un code.',
            style: TextStyle(fontSize: 12),
          ),
        ],
      ),
    );
  }
}