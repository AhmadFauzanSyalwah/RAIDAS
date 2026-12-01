import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;

class DashboardService {
  static const String _apiUrl = 'http://192.168.100.46:8000/api/dashboard';

  Future<Map<String, dynamic>> getDashboard() async {
    final user = FirebaseAuth.instance.currentUser;

    if (user == null) {
      throw Exception('Pengguna belum login.');
    }

    final idToken = await user.getIdToken();

    if (idToken == null) {
      throw Exception('Firebase ID Token tidak tersedia.');
    }

    final response = await http.get(
      Uri.parse(_apiUrl),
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

      return Map<String, dynamic>.from(hasil['data']);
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
