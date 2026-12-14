import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_database/firebase_database.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class ControlService {
  Future<void> setInterval(int interval) async {
    if (![10, 30, 60, 120].contains(interval)) {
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

    final body = interval == 10 ? {'minutes': 0.166667} : {'minutes': interval};

    final response = await http
        .post(
          Uri.parse(ApiServerConfig.endpoint('kontrol/interval')),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': 'Bearer $idToken',
          },
          body: jsonEncode(body),
        )
        .timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final result = jsonDecode(response.body);

      if (result['ok'] == true) {
        try {
          final intervalDetik = interval == 10 ? 10 : interval * 60;
          final intervalMenit = interval == 10 ? 0.166667 : interval.toDouble();

          await FirebaseDatabase.instance.ref('RAIDAS').update({
            'interval_detik': intervalDetik,
            'interval_menit': intervalMenit,
          });

          return;
        } catch (e) {
          throw Exception(
            'Interval berhasil disimpan oleh server, '
            'tetapi gagal memperbarui interval Dashboard: $e',
          );
        }
      }

      throw Exception(
        result['message'] ?? 'Gagal mengubah interval pemantauan.',
      );
    }

    if (response.statusCode == 401) {
      throw Exception('Autentikasi gagal. Silakan login kembali.');
    }

    if (response.statusCode == 422) {
      throw Exception(
        'Server menolak interval 10 detik. '
        'Detail respons: ${response.body}',
      );
    }

    throw Exception(
      'Gagal mengubah interval. '
      'HTTP ${response.statusCode}: ${response.body}',
    );
  }
}
