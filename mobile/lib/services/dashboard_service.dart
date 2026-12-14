
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class DashboardService {
  Future<Map<String, dynamic>> getDashboard() async {
    final user = FirebaseAuth.instance.currentUser;

    if (user == null) {
      throw Exception('Pengguna belum login.');
    }

    final idToken = await user.getIdToken();

    if (idToken == null) {
      throw Exception('Firebase ID Token tidak tersedia.');
    }

    final endpoint = ApiServerConfig.endpoint('dashboard');

    final response = await http.get(
      Uri.parse(endpoint),
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer $idToken',
      },
    ).timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final hasil = jsonDecode(response.body);

      if (hasil['success'] != true) {
        throw Exception(
          hasil['message'] ?? 'Gagal mengambil data Dashboard.',
        );
      }

      final data = Map<String, dynamic>.from(hasil['data']);
      final rawTerbaru = data['terbaru'];

      final terbaru = rawTerbaru is Map
          ? Map<String, dynamic>.from(rawTerbaru)
          : <String, dynamic>{};

      // Diagnostik sementara: tidak mencetak token autentikasi.
      debugPrint('===== DIAGNOSTIK DASHBOARD RAIDAS =====');
      debugPrint('API: $endpoint');
      debugPrint('Status HTTP: ${response.statusCode}');
      debugPrint('Status API: ${terbaru['status']}');
      debugPrint('Waktu data: ${terbaru['at']}');
      debugPrint('ID pemantauan: ${terbaru['id']}');
      debugPrint('=======================================');

      return data;
    }

    if (response.statusCode == 401) {
      throw Exception(
        'Autentikasi gagal. Silakan login kembali.',
      );
    }

    throw Exception(
      'Gagal mengambil Dashboard. '
      'HTTP ${response.statusCode}: ${response.body}',
    );
  }
}
