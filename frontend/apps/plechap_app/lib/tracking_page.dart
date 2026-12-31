import 'package:material_ui/material_ui.dart';

import 'api.dart';

class TrackingPage extends StatefulWidget {
  const TrackingPage({super.key});

  @override
  State<TrackingPage> createState() => _TrackingPageState();
}

class _TrackingPageState extends State<TrackingPage> {
  final ApiClient _api = ApiClient();
  final TextEditingController _controller = TextEditingController();
  late Future<Tracking> _future = Future.error('Aucun code');

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _submit() {
    if (_controller.text.trim().isEmpty) return;
    setState(() => _future = _api.tracking(_controller.text.trim()));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Suivre un colis')),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          TextField(
            controller: _controller,
            decoration: InputDecoration(
              labelText: 'Code de suivi',
              hintText: 'Ex. TRK-2026-000001',
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
            ),
          ),
          const SizedBox(height: 16),
          FilledButton(onPressed: _submit, child: const Text('Suivre')),
          const SizedBox(height: 24),
          FutureBuilder<Tracking>(
            future: _future,
            builder: (context, snapshot) {
              if (snapshot.connectionState != ConnectionState.done) {
                return const Center(child: CircularProgressIndicator());
              }
              if (snapshot.hasError) {
                return const Text('Colis introuvable.');
              }
              final tracking = snapshot.data!;
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(tracking.trackingNumber, style: Theme.of(context).textTheme.titleLarge),
                  const SizedBox(height: 8),
                  Text(tracking.status),
                  if (tracking.courierName != null) Text('Livreur : ${tracking.courierName}'),
                  if (tracking.etaMinutes != null) Text('Arrivée estimée : dans ${tracking.etaMinutes} min'),
                  if (tracking.distanceRemainingM != null)
                    Text('Distance restante : ${(tracking.distanceRemainingM! / 1000).toStringAsFixed(1)} km'),
                  const SizedBox(height: 16),
                  const Text('Chronologie', style: TextStyle(fontWeight: FontWeight.bold)),
                  ...tracking.timeline.map((event) => Text(
                        '${event['at'] ?? ''} — ${event['status'] ?? ''}',
                      )),
                ],
              );
            },
          ),
        ],
      ),
    );
  }
}