import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;

class LedControlService {
  static const String _apiUrl = 'http://192.168.100.46:8000/api/kontrol/led';

  static const String _aktivitasUrl =
      'http://192.168.100.46:8000/api/kontrol/led/aktivitas';

  // Mengaktifkan mode otomatis.
  Future<void> setModeAutomatic() async {
    await _sendCommand({
      'mode': 'otomatis',
    });
  }

  // Mengaktifkan mode manual tanpa mengubah kondisi LED.
  Future<void> setModeManual() async {
    await _sendCommand({
      'mode': 'manual',
    });
  }

  // Mengatur kondisi LED ketika mode manual aktif.
  Future<void> setManual(bool isOn) async {
    await _sendCommand({
      'mode': 'manual',
      'on': isOn,
    });
  }

  // Mengambil riwayat aktivitas LED dari Laravel.
  Future<List<Map<String, dynamic>>> getAktivitasLed() async {
    final user = FirebaseAuth.instance.currentUser;

    if (user == null) {
      throw Exception('Pengguna belum login.');
    }

    final idToken = await user.getIdToken();

    if (idToken == null) {
      throw Exception('Firebase ID Token tidak tersedia.');
    }

    final response = await http.get(
      Uri.parse(_aktivitasUrl),
      headers: {
        'Accept': 'application/json',
        'Authorization': 'Bearer $idToken',
      },
    ).timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final result = jsonDecode(response.body);

      if (result is! Map || result['ok'] != true) {
        throw Exception('Gagal mengambil riwayat aktivitas LED.');
      }

      final data = result['data'];

      if (data is! List) {
        throw Exception('Format data riwayat LED tidak valid.');
      }

      return data
          .whereType<Map>()
          .map((item) => Map<String, dynamic>.from(item))
          .toList();
    }

    if (response.statusCode == 401) {
      throw Exception(
        'Autentikasi gagal. Silakan login kembali.',
      );
    }

    throw Exception(
      'Gagal mengambil riwayat LED. '
      'HTTP ${response.statusCode}: ${response.body}',
    );
  }

  Future<void> _sendCommand(
    Map<String, dynamic> payload,
  ) async {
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
          Uri.parse(_apiUrl),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': 'Bearer $idToken',
          },
          body: jsonEncode(payload),
        )
        .timeout(const Duration(seconds: 15));

    if (response.statusCode == 200) {
      final result = jsonDecode(response.body);

      if (result['ok'] == true || result['success'] == true) {
        return;
      }

      throw Exception(
        result['message'] ?? 'Perintah LED gagal.',
      );
    }

    if (response.statusCode == 401) {
      throw Exception(
        'Autentikasi gagal. Silakan login kembali.',
      );
    }

    if (response.statusCode == 422) {
      throw Exception('Data kontrol LED tidak valid.');
    }

    throw Exception(
      'Gagal mengontrol LED. '
      'HTTP ${response.statusCode}: ${response.body}',
    );
  }
}
