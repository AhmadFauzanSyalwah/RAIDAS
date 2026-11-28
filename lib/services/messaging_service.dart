import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

class MessagingService {
  final FirebaseMessaging _messaging = FirebaseMessaging.instance;

  Future<void> initialize() async {
    try {
      // Meminta izin notifikasi
      final settings = await _messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      debugPrint(
        'Status izin notifikasi: ${settings.authorizationStatus}',
      );

      // Mendengarkan notifikasi ketika aplikasi terbuka
      FirebaseMessaging.onMessage.listen((RemoteMessage message) {
        debugPrint('Notifikasi diterima saat aplikasi terbuka');
        debugPrint('Judul: ${message.notification?.title}');
        debugPrint('Isi: ${message.notification?.body}');
      });

      // Memantau perubahan token
      _messaging.onTokenRefresh.listen((newToken) {
        debugPrint('FCM TOKEN BARU: $newToken');
      });

      // Mengambil token perangkat
      try {
        final token = await _messaging.getToken();
        debugPrint('FCM DEVICE TOKEN: $token');
      } catch (e) {
        debugPrint('Gagal mengambil FCM token: $e');
        debugPrint('Aplikasi tetap dapat dijalankan.');
      }
    } catch (e) {
      debugPrint('Gagal menginisialisasi FCM: $e');
      debugPrint('Aplikasi tetap dapat dijalankan.');
    }
  }
}
