import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';

class MessagingService {
  final FirebaseMessaging _messaging = FirebaseMessaging.instance;

  // Alamat API Laravel pada laptop server
  static const String _apiUrl = 'http://192.168.100.46:8000/api/device-tokens';

  Future<void> initialize() async {
    try {
      final settings = await _messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      debugPrint(
        'Status izin notifikasi: ${settings.authorizationStatus}',
      );

      FirebaseMessaging.onMessage.listen((RemoteMessage message) {
        debugPrint('Notifikasi diterima saat aplikasi terbuka');
        debugPrint('Judul: ${message.notification?.title}');
        debugPrint('Isi: ${message.notification?.body}');
      });

      // Mendaftarkan ulang token jika FCM memberikan token baru
      _messaging.onTokenRefresh.listen((newToken) {
        debugPrint('FCM token diperbarui.');
        _registerToken(newToken);
      });

      // Mengambil token perangkat
      final token = await _messaging.getToken();

      if (token != null) {
        debugPrint('FCM device token berhasil diperoleh.');
      }
    } catch (e) {
      debugPrint('Gagal menginisialisasi FCM: $e');
    }
  }

  // Dipanggil setelah pengguna berhasil login
  Future<void> registerCurrentDevice() async {
    try {
      final token = await _messaging.getToken();

      if (token == null) {
        debugPrint('FCM token belum tersedia.');
        return;
      }

      await _registerToken(token);
    } catch (e) {
      debugPrint('Gagal mengambil token perangkat: $e');
    }
  }

  // Mengirim token perangkat ke API Laravel
  Future<void> _registerToken(String fcmToken) async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint('Pengguna belum login. Pendaftaran token ditunda.');
        return;
      }

      final idToken = await user.getIdToken();

      if (idToken == null) {
        debugPrint('Firebase ID Token tidak tersedia.');
        return;
      }

      final response = await http
          .post(
            Uri.parse(_apiUrl),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'Authorization': 'Bearer $idToken',
            },
            body: jsonEncode({
              'token': fcmToken,
              'device_name': 'Android',
              'platform': 'android',
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        debugPrint('Token FCM berhasil didaftarkan ke server.');
      } else {
        debugPrint(
          'Pendaftaran token gagal. '
          'HTTP ${response.statusCode}: ${response.body}',
        );
      }
    } catch (e) {
      debugPrint('Gagal mengirim token FCM ke server: $e');
    }
  }
}
