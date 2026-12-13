import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class CameraCaptureService {
  Future<Map<String, dynamic>> requestCaptureResult() async {
    final user = FirebaseAuth.instance.currentUser;

    if (user == null) {
      throw Exception('Pengguna belum login.');
    }

    final idToken = await user.getIdToken();

    if (idToken == null) {
      throw Exception('Firebase ID Token tidak tersedia.');
    }

    final response = await http.post(
      Uri.parse(
        ApiServerConfig.endpoint('kontrol/ambil'),
      ),
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Authorization': 'Bearer $idToken',
      },
    ).timeout(const Duration(seconds: 90));

    Map<String, dynamic> result = {};

    if (response.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(response.body);
        if (decoded is Map<String, dynamic>) {
          result = decoded;
        }
      } catch (_) {
        throw Exception('Respons server tidak valid.');
      }
    }

    if (response.statusCode == 201) {
      if (result['request_id'] == null) {
        throw Exception(
          'Server tidak mengembalikan ID permintaan gambar.',
        );
      }

      return result;
    }

    final message = result['message']?.toString();

    if (response.statusCode == 401) {
      throw Exception('Autentikasi gagal. Silakan login kembali.');
    }

    if (response.statusCode == 409) {
      throw Exception(
        message ?? 'Perangkat RAIDAS belum terdaftar.',
      );
    }

    if (response.statusCode == 502) {
      throw Exception(
        message ?? 'Backend kamera atau CNN gagal memproses gambar.',
      );
    }

    if (response.statusCode == 429) {
      throw Exception(
        'Terlalu banyak permintaan. Silakan coba lagi.',
      );
    }

    throw Exception(
      message ?? 'Gagal meminta capture. HTTP ${response.statusCode}.',
    );
  }

  Future<int> requestCapture() async {
    final result = await requestCaptureResult();
    return int.parse(result['request_id'].toString());
  }
}
