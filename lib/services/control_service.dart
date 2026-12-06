import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class ControlService {
  Future<void> setInterval(int minutes) async {
    if (![30, 60, 120].contains(minutes)) {
      throw Exception('Pilihan interval tidak valid.');
    }

    final user = FirebaseAuth.instance.currentUser;

    if (user == null) {
      throw Exception('Pengguna belum login.');
    }

    final idToken = await user.getIdToken();

    if (idToken == null) {
      throw Exception('Firebase ID Token tidak tersedia.');
    }

    final response = await http
        .post(
          Uri.parse(
            ApiServerConfig.endpoint('kontrol/interval'),
          ),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': 'Bearer $idToken',
          },
          body: jsonEncode({
            'minutes': minutes,
          }),
        )
        .timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final result = jsonDecode(response.body);

      if (result['ok'] == true) {
        return;
      }

      throw Exception(
        result['message'] ?? 'Gagal mengubah interval pemantauan.',
      );
    }

    if (response.statusCode == 401) {
      throw Exception(
        'Autentikasi gagal. Silakan login kembali.',
      );
    }

    if (response.statusCode == 422) {
      throw Exception('Data interval yang dikirim tidak valid.');
    }

    throw Exception(
      'Gagal mengubah interval. '
      'HTTP ${response.statusCode}: ${response.body}',
    );
  }
}
