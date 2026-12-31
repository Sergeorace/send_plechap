import 'package:material_ui/material_ui.dart';

import 'api.dart';

class TrackingPage extends StatefulWidget {
  const TrackingPage({super.key, this.code});

  final String? code;

  @override
  State<TrackingPage> createState() => _TrackingPageState();
}

class _TrackingPageState extends State<TrackingPage> {
  final ApiClient _api = ApiClient();
  final TextEditingController _controller = TextEditingController();
  late Future<Tracking> _future;

  @override
  void initState() {
    super.initState();
    _controller.text = widget.code ?? '';
    _future = widget.code == null ? Future.error('Aucun code') : _api.tracking(widget.code!);
  }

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
          if (widget.code == null) ...[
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
          ],
          const SizedBox(height: 24),
          FutureBuilder<Tracking>(
            future: _future,
            builder: (context, snapshot) {
              if (snapshot.connectionState != ConnectionState.done) {
                return const Center(child: CircularProgressIndicator());
              }
              if (snapshot.hasError) {
                return Text('Colis introuvable.\n${snapshot.error}', textAlign: TextAlign.center);
              }
              final tracking = snapshot.data!;
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(tracking.trackingNumber, style: Theme.of(context).textTheme.titleLarge),
                  const SizedBox(height: 8),
                  Text(_statusLabel(tracking.status), style: const TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 16),
                  if (tracking.courierName != null)
                    _Info('Livreur', '${tracking.courierName}${tracking.vehicleType != null ? ' · ${tracking.vehicleType}' : ''}'),
                  if (tracking.etaMinutes != null)
                    _Info('Arrivée estimée', 'Dans ${tracking.etaMinutes} min'),
                  if (tracking.distanceRemainingM != null)
                    _Info('Distance restante', '${(tracking.distanceRemainingM! / 1000).toStringAsFixed(1)} km'),
                  if (tracking.positionAgeSeconds != null)
                    _Info('Position', 'Il y a ${tracking.positionAgeSeconds} s'),
                  const SizedBox(height: 24),
                  const Text('Chronologie', style: TextStyle(fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  ...tracking.timeline.map((event) => Padding(
                        padding: const EdgeInsets.symmetric(vertical: 6),
                        child: Text(
                          '${event['at'] ?? ''} — ${event['status'] ?? ''}${event['note'] != null ? ' · ${event['note']}' : ''}',
                        ),
                      )),
                ],
              );
            },
          ),
        ],
      ),
    );
  }

  String _statusLabel(String status) {
    return switch (status) {
      'pending' => 'En attente',
      'offered' => 'Offre en cours',
      'assigned' => 'Livreur assigné',
      'picked_up' => 'Colis récupéré',
      'in_transit' => 'En route',
      'arrived' => 'Arrivé à destination',
      'delivered' => 'Livré',
      'failed' => 'Échec de livraison',
      'cancelled' => 'Annulée',
      'returned' => 'Retournée',
      _ => status,
    };
  }
}

class _Info extends StatelessWidget {
  const _Info(String this.label, String this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        children: [
          SizedBox(
            width: 160,
            child: Text(label, style: Theme.of(context).textTheme.bodySmall),
          ),
          Expanded(child: Text(value, style: Theme.of(context).textTheme.bodyMedium)),
        ],
      ),
    );
  }
}