import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../state/app_state.dart';

/// First screen of the app: the user enters the address of the Fotobook server to work with.
class ConnectScreen extends StatefulWidget {
  const ConnectScreen({super.key});

  @override
  State<ConnectScreen> createState() => _ConnectScreenState();
}

class _ConnectScreenState extends State<ConnectScreen> {
  late final TextEditingController _addressController;
  bool _isConnecting = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _addressController = TextEditingController(text: context.read<AppState>().backendUrl ?? '');
  }

  @override
  void dispose() {
    _addressController.dispose();
    super.dispose();
  }

  Future<void> _handleConnect() async {
    setState(() {
      _isConnecting = true;
      _error = null;
    });

    try {
      await context.read<AppState>().connectToBackend(_addressController.text);
      // Connected - this screen is replaced by the login screen.
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString().replaceAll('Exception: ', '');
        _isConnecting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final appState = context.watch<AppState>();

    return Scaffold(
      backgroundColor: Colors.white,
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(32),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 400),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(Icons.dns_rounded, size: 64, color: Color(0xFF2563EB)),
                const SizedBox(height: 24),
                const Text(
                  'Connect to your server',
                  style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 8),
                const Text(
                  'Enter the address of your Fotobook server',
                  style: TextStyle(fontSize: 16, color: Color(0xFF64748B)),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 48),
                TextField(
                  controller: _addressController,
                  autofocus: true,
                  enabled: !_isConnecting,
                  decoration: InputDecoration(
                    labelText: 'Server address',
                    hintText: 'local.fotobook.com/api',
                    errorText: _error,
                    errorMaxLines: 3,
                  ),
                  keyboardType: TextInputType.url,
                  textInputAction: TextInputAction.done,
                  onSubmitted: (_) => _handleConnect(),
                ),
                const SizedBox(height: 24),
                SizedBox(
                  height: 48,
                  child: ElevatedButton(
                    onPressed: _isConnecting ? null : _handleConnect,
                    child: _isConnecting
                        ? const SizedBox(
                            width: 24,
                            height: 24,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Text('Connect'),
                  ),
                ),
                if (appState.backendUrl != null) ...[
                  const SizedBox(height: 12),
                  TextButton(
                    onPressed: _isConnecting ? null : appState.cancelChoosingBackend,
                    child: const Text('Cancel'),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
