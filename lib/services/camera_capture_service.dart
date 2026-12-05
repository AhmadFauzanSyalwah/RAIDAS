
import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;

class CameraCaptureService {
  static const String _apiUrl =
      'http://192.168.100.46:8000/api/kontrol/ambil';

  Future<int> requestCapture() async {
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
        )
        .timeout(const Duration(seconds: 15));

    if (response.statusCode == 201) {
      final result = jsonDecode(response.body);
      final requestId = result['request_id'];

      if (requestId == null) {
        throw Exception(
          'Server tidak mengembalikan ID permintaan gambar.',
        );
      }

      return int.parse(requestId.toString());
    }

    final Map<String, dynamic> result =
        response.body.isNotEmpty
            ? jsonDecode(response.body)
            : {};

    final message = result['message']?.toString();

    if (response.statusCode == 401) {
      throw Exception(
        'Autentikasi gagal. Silakan login kembali.',
      );
    }

    if (response.statusCode == 409) {
      throw Exception(
        message ?? 'Perangkat RAIDAS belum terdaftar.',
      );
    }

    if (response.statusCode == 502) {
      throw Exception(
        message ?? 'Server gagal mengirim perintah ke Firebase.',
      );
    }

    if (response.statusCode == 429) {
      throw Exception(
        'Terlalu banyak permintaan. Silakan coba lagi nanti.',
      );
    }

    throw Exception(
      message ??
          'Gagal meminta pengambilan gambar. '
              'HTTP ${response.statusCode}.',
    );
  }
}

