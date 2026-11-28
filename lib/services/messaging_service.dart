
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

class MessagingService {
  final FirebaseMessaging _messaging =
      FirebaseMessaging.instance;

  Future<void> initialize() async {
    // Meminta izin notifikasi dari pengguna
    final settings = await _messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );

    debugPrint(
      'Status izin notifikasi: ${settings.authorizationStatus}',
    );

    // Mengambil token perangkat
    final token = await _messaging.getToken();

    debugPrint('FCM DEVICE TOKEN: $token');

    // Memantau perubahan token
    _messaging.onTokenRefresh.listen((newToken) {
      debugPrint('FCM TOKEN BARU: $newToken');
    });

    // Menerima pesan ketika aplikasi sedang terbuka
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      debugPrint('Notifikasi diterima saat aplikasi terbuka');
      debugPrint('Judul: ${message.notification?.title}');
      debugPrint('Isi: ${message.notification?.body}');
    });
  }
}
