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

  static const String _wargaTopic = 'raidas_warga';

  static const AndroidNotificationChannel _channel = AndroidNotificationChannel(
    'raidas_notifications',
    'RAIDAS Notifications',
    description: 'Notifikasi dari aplikasi RAIDAS.',
    importance: Importance.max,
  );

  static const Duration _requestTimeout = Duration(seconds: 15);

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
          AndroidInitializationSettings('ic_stat_raidas');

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

      // Pesan ketika aplikasi berada di foreground.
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

      // Aplikasi dibuka melalui notifikasi.
      FirebaseMessaging.onMessageOpenedApp.listen(
        _handleRemoteNotificationTap,
      );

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
          debugPrint(
            'Pengguna belum memenuhi syarat registrasi token baru.',
          );
          return;
        }

        // Pastikan warga tetap berlangganan topik.
        try {
          await _subscribeWargaTopicIfEligible(user);
        } catch (e) {
          debugPrint('Pembaruan langganan topik dilewati: $e');
        }

        final success = await _registerToken(newToken);

        if (!success) {
          debugPrint('Registrasi token hasil refresh belum berhasil.');
        }
      });

      final token = await _messaging.getToken();

      if (token != null) {
        debugPrint('FCM device token berhasil diperoleh.');
        debugPrint('FCM_TOKEN: $token');
      } else {
        debugPrint('FCM token belum tersedia.');
      }
    } catch (e) {
      debugPrint('Gagal menginisialisasi FCM: $e');
    }
  }

  // Admin dan warga terverifikasi dapat menerima notifikasi.
  bool _isEligibleUser(User user) {
    if (UserRoleService.isAdmin) {
      return true;
    }

    return user.emailVerified;
  }

  // Hanya warga terverifikasi yang berlangganan topik umum.
  Future<void> _subscribeWargaTopicIfEligible(User user) async {
    if (UserRoleService.isAdmin || !user.emailVerified) {
      debugPrint('Langganan topik warga tidak diberikan kepada pengguna ini.');
      return;
    }

    // Pastikan akun belum berganti.
    final currentUser = FirebaseAuth.instance.currentUser;

    if (currentUser == null || currentUser.uid != user.uid) {
      debugPrint('Sesi berubah. Langganan topik dibatalkan.');
      return;
    }

    await _messaging.subscribeToTopic(_wargaTopic);

    debugPrint('Perangkat berhasil berlangganan topik warga.');
  }

  // Melepas langganan topik warga sebelum logout.
  Future<void> _unsubscribeWargaTopicIfEligible(User user) async {
    if (UserRoleService.isAdmin || !user.emailVerified) {
      return;
    }

    final currentUser = FirebaseAuth.instance.currentUser;

    if (currentUser == null || currentUser.uid != user.uid) {
      debugPrint('Sesi berubah. Pelepasan topik dibatalkan.');
      return;
    }

    await _messaging.unsubscribeFromTopic(_wargaTopic);

    debugPrint('Langganan topik warga berhasil dilepas.');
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
      icon: 'ic_stat_raidas',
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

  // Registrasi token perangkat setelah login.
  // Mengembalikan true hanya jika server menerima token.
  Future<bool> registerCurrentDevice() async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint('Tidak ada pengguna login untuk registrasi FCM.');
        return false;
      }

      if (!_isEligibleUser(user)) {
        debugPrint(
          'Pengguna belum memenuhi syarat registrasi notifikasi.',
        );
        return false;
      }

      // Langganan topik tidak boleh menghalangi registrasi Laravel.
      try {
        await _subscribeWargaTopicIfEligible(user);
      } catch (e) {
        debugPrint('Langganan topik warga gagal: $e');
      }

      final token = await _messaging.getToken();

      if (token == null || token.isEmpty) {
        debugPrint('FCM token belum tersedia.');
        return false;
      }

      return await _registerToken(token);
    } catch (e) {
      debugPrint('Gagal mendaftarkan perangkat FCM: $e');
      return false;
    }
  }

  // Menonaktifkan token FCM ketika pengguna logout.
  // Langganan topik warga dilepas tanpa mengubah endpoint Laravel.
  Future<bool> deactivateCurrentDevice() async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint(
          'Tidak ada pengguna aktif untuk penonaktifan token.',
        );
        return false;
      }

      // Lepas topik warga terlebih dahulu.
      // Jika gagal, logout dan proses Laravel tetap dapat dilanjutkan.
      try {
        await _unsubscribeWargaTopicIfEligible(user);
      } catch (e) {
        debugPrint('Pelepasan topik warga dilewati: $e');
      }

      final token = await _messaging.getToken();

      if (token == null || token.isEmpty) {
        debugPrint('Token FCM tidak tersedia untuk dinonaktifkan.');
        return false;
      }

      final idToken = await user.getIdToken();

      if (idToken == null || idToken.isEmpty) {
        debugPrint('Firebase ID Token tidak tersedia.');
        return false;
      }

      // Pastikan sesi belum berubah.
      final currentUser = FirebaseAuth.instance.currentUser;

      if (currentUser == null || currentUser.uid != user.uid) {
        debugPrint(
          'Sesi berubah. Penonaktifan token dibatalkan.',
        );
        return false;
      }

      final response = await http
          .post(
            Uri.parse(
              ApiServerConfig.endpoint('device-tokens/deactivate'),
            ),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'Authorization': 'Bearer $idToken',
            },
            body: jsonEncode({
              'token': token,
            }),
          )
          .timeout(_requestTimeout);

      if (response.statusCode == 200 || response.statusCode == 204) {
        debugPrint('Token FCM berhasil dinonaktifkan.');
        return true;
      }

      debugPrint(
        'Penonaktifan token gagal. '
        'HTTP ${response.statusCode}: ${response.body}',
      );

      return false;
    } catch (e) {
      debugPrint('Gagal menonaktifkan token FCM: $e');
      return false;
    }
  }

  // Mengirim token FCM ke Laravel.
  Future<bool> _registerToken(String fcmToken) async {
    try {
      final user = FirebaseAuth.instance.currentUser;

      if (user == null) {
        debugPrint(
          'Pengguna belum login. Registrasi token dibatalkan.',
        );
        return false;
      }

      if (!_isEligibleUser(user)) {
        debugPrint(
          'Pengguna belum memenuhi syarat. Registrasi token dilewati.',
        );
        return false;
      }

      final idToken = await user.getIdToken();

      if (idToken == null || idToken.isEmpty) {
        debugPrint('Firebase ID Token tidak tersedia.');
        return false;
      }

      // Memastikan sesi belum berubah.
      final currentUser = FirebaseAuth.instance.currentUser;

      if (currentUser == null || currentUser.uid != user.uid) {
        debugPrint('Sesi berubah. Registrasi token dibatalkan.');
        return false;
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
          .timeout(_requestTimeout);

      if (response.statusCode == 200 || response.statusCode == 201) {
        debugPrint('Token FCM berhasil didaftarkan ke server.');
        return true;
      }

      debugPrint(
        'Pendaftaran token gagal. '
        'HTTP ${response.statusCode}: ${response.body}',
      );

      return false;
    } catch (e) {
      debugPrint('Gagal mengirim token FCM ke server: $e');
      return false;
    }
  }
}
