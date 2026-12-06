import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class RiwayatService {
  Future<Map<String, dynamic>> getRiwayat({
    String? pencarian,
    String? sumber,
    int page = 1,
  }) async {
    final user = FirebaseAuth.instance.currentUser;

    if (user == null) {
      throw Exception('Pengguna belum login.');
    }

    final idToken = await user.getIdToken();

    if (idToken == null) {
      throw Exception('Firebase ID Token tidak tersedia.');
    }

    final queryParameters = <String, String>{
      'page': page.toString(),
    };

    if (pencarian != null && pencarian.trim().isNotEmpty) {
      queryParameters['q'] = pencarian.trim();
    }

    if (sumber != null && sumber.isNotEmpty) {
      queryParameters['sumber'] = sumber;
    }

    final uri = Uri.parse(
      ApiServerConfig.endpoint('riwayat'),
    ).replace(
      queryParameters: queryParameters,
    );

    final response = await http.get(
      uri,
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer $idToken',
      },
    ).timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final hasil = jsonDecode(response.body);

      if (hasil['success'] != true) {
        throw Exception(
          hasil['message'] ?? 'Gagal mengambil riwayat pemantauan.',
        );
      }

      return Map<String, dynamic>.from(hasil);
    }

    if (response.statusCode == 401) {
      throw Exception(
        'Autentikasi gagal. Silakan login kembali.',
      );
    }

    throw Exception(
      'Gagal mengambil riwayat. HTTP ${response.statusCode}: ${response.body}',
    );
  }
}
