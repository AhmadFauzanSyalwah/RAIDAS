import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:http/http.dart' as http;
import 'package:raidas_mobile/config/api_server_config.dart';
import 'package:raidas_mobile/services/user_role_service.dart';

class MessagingService {
  final FirebaseMessaging _messaging = FirebaseMessaging.instance;

  final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  // Channel notifikasi Android.
  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'raidas_notifications',
    'RAIDAS Notifications',
    description: 'Notifikasi dari aplikasi RAIDAS.',
    importance: Importance.max,
  );

  // Inisialisasi Firebase Messaging dan notifikasi lokal.
  Future<void> initialize() async {
    try {
      // Meminta izin notifikasi.
      final settings = await _messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      debugPrint(
        'Status izin notifikasi: ${settings.authorizationStatus}',
      );

      // Inisialisasi notifikasi lokal Android.
      const initializationSettingsAndroid =
          AndroidInitializationSettings('@mipmap/ic_launcher');

      const initializationSettings = InitializationSettings(
        android: initializationSettingsAndroid,
      );

      await _localNotifications.initialize(
        initializationSettings,
      );

      // Membuat channel notifikasi Android.
      final androidPlugin =
          _localNotifications.resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();

      await androidPlugin?.createNotificationChannel(_channel);

      // Menerima notifikasi ketika aplikasi terbuka.
      FirebaseMessaging.onMessage.listen((RemoteMessage message) async {
        debugPrint('Notifikasi FCM diterima saat aplikasi terbuka.');

        final title = message.notification?.title ??
            message.data['title']?.toString() ??
            'RAIDAS';

        final body = message.notification?.body ??
            message.data['body']?.toString() ??
            'Anda menerima notifikasi baru.';

        debugPrint('Judul: $title');
        debugPrint('Isi: $body');

        await _showNotification(
          title: title,
          body: body,
          id: message.hashCode,
        );
      });

      // Mendaftarkan ulang token jika FCM memberikan token baru.
      _messaging.onTokenRefresh.listen((newToken) {
        debugPrint('FCM token diperbarui.');
        _registerToken(newToken);
      });

      // Mengambil token perangkat.
      final token = await _messaging.getToken();

      if (token != null) {
        debugPrint('FCM device token berhasil diperoleh.');
      }
    } catch (e) {
      debugPrint('Gagal menginisialisasi FCM: $e');
    }
  }

  // Menampilkan notifikasi lokal.
  Future<void> _showNotification({
    required String title,
    required String body,
    required int id,
  }) async {
    const androidDetails = AndroidNotificationDetails(
      'raidas_notifications',
      'RAIDAS Notifications',
      channelDescription: 'Notifikasi dari aplikasi RAIDAS.',
      importance: Importance.max,
      priority: Priority.high,
      playSound: true,
    );

    const notificationDetails = NotificationDetails(
      android: androidDetails,
    );

    await _localNotifications.show(
      id,
      title,
      body,
      notificationDetails,
    );
  }

  // Dipanggil setelah pengguna berhasil login.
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

  // Mengirim token perangkat ke API Laravel.
  Future<void> _registerToken(String fcmToken) async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint('Pengguna belum login. Pendaftaran token ditunda.');
        return;
      }

      // Warga wajib memverifikasi email sebelum mendaftarkan token.
      // Admin tetap diperbolehkan menggunakan mekanisme sebelumnya.
      if (!user.emailVerified && !UserRoleService.isAdmin) {
        debugPrint(
          'Email Warga belum terverifikasi. '
          'Pendaftaran token FCM dilewati.',
        );
        return;
      }

      final idToken = await user.getIdToken();

      if (idToken == null) {
        debugPrint('Firebase ID Token tidak tersedia.');
        return;
      }

      final response = await http
          .post(
            Uri.parse(
              ApiServerConfig.endpoint('device-tokens'),
            ),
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
