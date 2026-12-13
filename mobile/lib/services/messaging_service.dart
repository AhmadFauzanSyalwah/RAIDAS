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

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'raidas_notifications',
    'RAIDAS Notifications',
    description: 'Notifikasi dari aplikasi RAIDAS.',
    importance: Importance.max,
  );

  // Inisialisasi Firebase Messaging dan notifikasi lokal.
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

      const initializationSettingsAndroid =
          AndroidInitializationSettings('@mipmap/ic_launcher');

      const initializationSettings = InitializationSettings(
        android: initializationSettingsAndroid,
      );

      await _localNotifications.initialize(
        initializationSettings,
        onDidReceiveNotificationResponse: (response) {
          _handleLocalNotificationTap(response.payload);
        },
      );

      final androidPlugin =
          _localNotifications.resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();

      await androidPlugin?.createNotificationChannel(_channel);

      // Menerima pesan ketika aplikasi sedang terbuka.
      FirebaseMessaging.onMessage.listen((RemoteMessage message) async {
        debugPrint('FCM diterima saat aplikasi foreground.');

        final title = message.notification?.title ??
            message.data['title']?.toString() ??
            'RAIDAS';

        final body = message.notification?.body ??
            message.data['body']?.toString() ??
            'Anda menerima notifikasi baru.';

        await _showNotification(
          title: title,
          body: body,
          id: message.hashCode,
          payload: jsonEncode(message.data),
        );
      });

      // Aplikasi dibuka melalui notifikasi FCM.
      FirebaseMessaging.onMessageOpenedApp.listen((message) {
        _handleRemoteNotificationTap(message);
      });

      // Memeriksa notifikasi yang membuka aplikasi dari keadaan tertutup.
      final initialMessage = await _messaging.getInitialMessage();

      if (initialMessage != null) {
        _handleRemoteNotificationTap(initialMessage);
      }

      // Registrasi ulang ketika token FCM berubah.
      _messaging.onTokenRefresh.listen((newToken) async {
        debugPrint('FCM token diperbarui.');

        final user = FirebaseAuth.instance.currentUser;

        if (user == null) {
          debugPrint(
            'Token baru belum diregistrasikan karena pengguna logout.',
          );
          return;
        }

        if (!_isEligibleUser(user)) {
          return;
        }

        await _registerToken(newToken);
      });

      final token = await _messaging.getToken();

      if (token != null) {
        debugPrint('FCM device token berhasil diperoleh.');
      }
    } catch (e) {
      debugPrint('Gagal menginisialisasi FCM: $e');
    }
  }

  // Admin dan Warga terverifikasi dapat menerima notifikasi.
  bool _isEligibleUser(User user) {
    if (UserRoleService.isAdmin) {
      return true;
    }

    return user.emailVerified;
  }

  // Menampilkan notifikasi lokal ketika aplikasi terbuka.
  Future<void> _showNotification({
    required String title,
    required String body,
    required int id,
    String? payload,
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
      payload: payload,
    );
  }

  // Menangani tap notifikasi lokal.
  void _handleLocalNotificationTap(String? payload) {
    debugPrint('Notifikasi lokal RAIDAS dibuka.');

    if (payload == null || payload.isEmpty) {
      return;
    }

    try {
      final data = jsonDecode(payload);

      if (data is Map<String, dynamic>) {
        debugPrint('Data notifikasi: $data');
      }
    } catch (e) {
      debugPrint('Payload notifikasi lokal bukan JSON valid.');
    }
  }

  // Menangani tap notifikasi FCM.
  void _handleRemoteNotificationTap(RemoteMessage message) {
    debugPrint('Notifikasi FCM RAIDAS dibuka.');

    if (message.data.isNotEmpty) {
      debugPrint('Data notifikasi: ${message.data}');
    }
  }

  // Registrasi token perangkat setelah pengguna berhasil login.
  Future<void> registerCurrentDevice() async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint('Tidak ada pengguna login untuk registrasi FCM.');
        return;
      }

      if (!_isEligibleUser(user)) {
        debugPrint(
          'Pengguna belum memenuhi syarat registrasi notifikasi.',
        );
        return;
      }

      final token = await _messaging.getToken();

      if (token == null) {
        debugPrint('FCM token belum tersedia.');
        return;
      }

      await _registerToken(token);
    } catch (e) {
      debugPrint('Gagal mendaftarkan perangkat FCM: $e');
    }
  }

  // Dipertahankan agar pemanggil logout yang sudah ada tidak rusak.
  // Belum menonaktifkan token karena endpoint Laravel belum tersedia.
  Future<bool> deactivateCurrentDevice() async {
    debugPrint(
      'Penonaktifan token FCM dilewati: endpoint belum tersedia.',
    );

    return false;
  }

  // Mengirim token FCM ke endpoint Laravel yang sudah tersedia.
  Future<void> _registerToken(String fcmToken) async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint('Pengguna belum login. Registrasi token dibatalkan.');
        return;
      }

      if (!_isEligibleUser(user)) {
        debugPrint(
          'Pengguna belum memenuhi syarat. Registrasi token dilewati.',
        );
        return;
      }

      final idToken = await user.getIdToken();

      if (idToken == null) {
        debugPrint('Firebase ID Token tidak tersedia.');
        return;
      }

      // Memastikan sesi belum berubah.
      final currentUser = FirebaseAuth.instance.currentUser;

      if (currentUser == null || currentUser.uid != user.uid) {
        debugPrint('Sesi berubah. Registrasi token dibatalkan.');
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
