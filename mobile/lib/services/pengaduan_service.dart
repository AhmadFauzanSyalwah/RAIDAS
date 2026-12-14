import 'dart:convert';
import 'dart:io';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';

class PengaduanService {
  static const Duration _timeout = Duration(seconds: 30);

  final FirebaseAuth _auth = FirebaseAuth.instance;

  Future<String> _ambilToken({bool refresh = false}) async {
    final user = _auth.currentUser;

    if (user == null) {
      throw Exception('Sesi login tidak ditemukan. Silakan login kembali.');
    }

    final token = await user.getIdToken(refresh);

    if (token == null || token.isEmpty) {
      throw Exception(
          'Firebase ID Token tidak tersedia. Silakan login kembali.');
    }

    return token;
  }

  Map<String, String> _headers(String token) {
    return {
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
    };
  }

  Map<String, dynamic> _decodeResponse(String body) {
    final decoded = jsonDecode(body);

    if (decoded is Map) {
      return Map<String, dynamic>.from(decoded);
    }

    throw const FormatException('Format respons server tidak sesuai.');
  }

  String _pesanError(http.Response response) {
    Map<String, dynamic> data;

    try {
      data = _decodeResponse(response.body);
    } catch (_) {
      data = {};
    }

    if (response.statusCode == 422) {
      final errors = data['errors'];

      if (errors is Map) {
        for (final value in errors.values) {
          if (value is List && value.isNotEmpty) {
            return value.first.toString();
          }
        }
      }

      return data['message']?.toString() ??
          'Data pengaduan tidak memenuhi validasi.';
    }

    if (response.statusCode == 401) {
      return 'Autentikasi gagal. Silakan login kembali.';
    }

    if (response.statusCode == 403 || response.statusCode == 404) {
      return 'Pengaduan tidak ditemukan atau bukan milik akun ini.';
    }

    return data['message']?.toString() ??
        'Permintaan gagal. HTTP ${response.statusCode}.';
  }

  Future<http.Response> _requestWithAuth({
    required Future<http.Response> Function(String token) request,
  }) async {
    var token = await _ambilToken();

    var response = await request(token).timeout(_timeout);

    if (response.statusCode == 401) {
      token = await _ambilToken(refresh: true);
      response = await request(token).timeout(_timeout);
    }

    return response;
  }

  Future<Map<String, dynamic>> getPengaduan({
    int page = 1,
  }) async {
    final uri = Uri.parse(
      ApiServerConfig.endpoint('pengaduan'),
    ).replace(
      queryParameters: {'page': page.toString()},
    );

    final response = await _requestWithAuth(
      request: (token) => http.get(
        uri,
        headers: _headers(token),
      ),
    );

    if (response.statusCode == 200) {
      return _decodeResponse(response.body);
    }

    throw Exception(_pesanError(response));
  }

  Future<Map<String, dynamic>> getDetailPengaduan(int id) async {
    final uri = Uri.parse(
      ApiServerConfig.endpoint('pengaduan/$id'),
    );

    final response = await _requestWithAuth(
      request: (token) => http.get(
        uri,
        headers: _headers(token),
      ),
    );

    if (response.statusCode == 200) {
      return _decodeResponse(response.body);
    }

    throw Exception(_pesanError(response));
  }

  Future<Map<String, dynamic>> kirimPengaduan({
    required String kategori,
    required String deskripsi,
    String? lokasi,
    File? foto,
  }) async {
    final uri = Uri.parse(
      ApiServerConfig.endpoint('pengaduan'),
    );

    Future<http.Response> kirim(String token) async {
      final request = http.MultipartRequest('POST', uri);

      request.headers.addAll(_headers(token));
      request.fields['kategori'] = kategori;
      request.fields['deskripsi'] = deskripsi;

      if (lokasi != null && lokasi.trim().isNotEmpty) {
        request.fields['lokasi'] = lokasi.trim();
      }

      if (foto != null) {
        request.files.add(
          await http.MultipartFile.fromPath('foto', foto.path),
        );
      }

      final streamedResponse = await request.send().timeout(_timeout);

      return http.Response.fromStream(streamedResponse);
    }

    final response = await _requestWithAuth(request: kirim);

    if (response.statusCode == 201) {
      return _decodeResponse(response.body);
    }

    throw Exception(_pesanError(response));
  }
}
