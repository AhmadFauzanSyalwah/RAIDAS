import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_database/firebase_database.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class ControlService {
  Future<void> setInterval(int interval) async {
    if (![5, 30, 60, 120].contains(interval)) {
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

    final body = interval == 5 ? {'seconds': 5} : {'minutes': interval};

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
          body: jsonEncode(body),
        )
        .timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final result = jsonDecode(response.body);

      if (result['ok'] == true) {
        try {
          final intervalDetik = interval == 5 ? 5 : interval * 60;
          final intervalMenit = interval == 5 ? 0 : interval;

          await FirebaseDatabase.instance.ref('RAIDAS').update({
            'interval_detik': intervalDetik,
            'interval_menit': intervalMenit,
            'pengaturan/interval_detik': intervalDetik,
            'pengaturan/interval_menit': intervalMenit,
          });

          return;
        } catch (e) {
          throw Exception(
            'Interval berhasil dikirim ke server, '
            'tetapi gagal memperbarui Firebase RAIDAS: $e',
          );
        }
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
