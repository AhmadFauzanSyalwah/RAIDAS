import 'package:flutter/material.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_messaging/firebase_messaging.dart';

import 'package:raidas_mobile/pages/login_page.dart';
import 'package:raidas_mobile/pages/home_shell.dart';
import 'package:raidas_mobile/theme/app_design_system.dart';
import 'package:raidas_mobile/theme/theme_controller.dart';
import 'package:raidas_mobile/services/messaging_service.dart';
import 'package:raidas_mobile/services/user_role_service.dart';

import 'firebase_options.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(
  RemoteMessage message,
) async {
  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );

  debugPrint(
    'FCM background diterima: ${message.messageId}',
  );

  debugPrint(
    'FCM background data: ${message.data}',
  );
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );

  FirebaseMessaging.onBackgroundMessage(
    firebaseMessagingBackgroundHandler,
  );

  await MessagingService().initialize();

  final themeController = await ThemeController.load();

  runApp(
    RaidasApp(themeController: themeController),
  );
}

class RaidasApp extends StatelessWidget {
  final ThemeController themeController;

  const RaidasApp({
    super.key,
    required this.themeController,
  });

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: themeController,
      builder: (context, child) {
        return MaterialApp(
          title: 'RAIDAS',
          debugShowCheckedModeBanner: false,
          theme: RaidasDesignSystem.lightTheme,
          darkTheme: RaidasDesignSystem.darkTheme,
          themeMode: themeController.themeMode,
          home: AuthGate(
            themeController: themeController,
          ),
        );
      },
    );
  }
}

class AuthGate extends StatefulWidget {
  final ThemeController themeController;

  const AuthGate({
    super.key,
    required this.themeController,
  });

  @override
  State<AuthGate> createState() => _AuthGateState();
}

class _AuthGateState extends State<AuthGate> {
  String? _registrationAttemptedUid;

  Future<void> _registerDeviceForActiveUser(User user) async {
    if (_registrationAttemptedUid == user.uid) {
      return;
    }

    final role = UserRoleService.currentRole;

    // Warga wajib memverifikasi email sebelum registrasi FCM.
    if (role == RaidasUserRole.warga && !user.emailVerified) {
      return;
    }

    // Pastikan pengguna masih sama.
    if (FirebaseAuth.instance.currentUser?.uid != user.uid) {
      return;
    }

    // Cegah pemanggilan berulang dari StreamBuilder.
    _registrationAttemptedUid = user.uid;

    debugPrint('Memulai registrasi FCM untuk sesi aktif.');

    bool success = false;

    try {
      success = await MessagingService().registerCurrentDevice();
    } catch (e) {
      debugPrint('Registrasi FCM gagal: $e');
    }

    if (success) {
      debugPrint('Registrasi FCM berhasil.');
      return;
    }

    debugPrint(
      'Registrasi FCM gagal. Akan mencoba ulang dalam 30 detik.',
    );

    await Future.delayed(const Duration(seconds: 30));

    if (!mounted) return;

    // Jangan mencoba registrasi jika pengguna telah berganti akun.
    if (FirebaseAuth.instance.currentUser?.uid != user.uid) {
      _registrationAttemptedUid = null;
      return;
    }

    _registrationAttemptedUid = null;

    // Memicu pemeriksaan ulang AuthGate.
    setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    return StreamBuilder<User?>(
      stream: FirebaseAuth.instance.idTokenChanges(),
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Scaffold(
            body: Center(
              child: CircularProgressIndicator(),
            ),
          );
        }

        if (snapshot.hasData) {
          final user = snapshot.data!;
          final role = UserRoleService.currentRole;

          // Warga wajib memverifikasi email sebelum masuk.
          if (role == RaidasUserRole.warga && !user.emailVerified) {
            return EmailVerificationScreen(user: user);
          }

          // Registrasi token untuk sesi aktif atau login baru.
          _registerDeviceForActiveUser(user);

          return HomeShell(
            themeController: widget.themeController,
            role: role,
          );
        }

        // Reset agar pengguna yang login kembali dapat didaftarkan.
        _registrationAttemptedUid = null;

        return const LoginPage();
      },
    );
  }
}

class EmailVerificationScreen extends StatefulWidget {
  final User user;

  const EmailVerificationScreen({
    super.key,
    required this.user,
  });

  @override
  State<EmailVerificationScreen> createState() =>
      _EmailVerificationScreenState();
}

class _EmailVerificationScreenState extends State<EmailVerificationScreen> {
  bool _isLoading = false;

  Future<void> _kirimUlangVerifikasi() async {
    if (_isLoading) return;

    setState(() => _isLoading = true);

    try {
      await FirebaseAuth.instance.currentUser?.sendEmailVerification();

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Email verifikasi berhasil dikirim ulang.',
            style: TextStyle(fontWeight: FontWeight.w600),
          ),
        ),
      );
    } on FirebaseAuthException catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            e.message ?? 'Gagal mengirim email verifikasi.',
            style: const TextStyle(fontWeight: FontWeight.w600),
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Terjadi kesalahan saat mengirim email.',
            style: TextStyle(fontWeight: FontWeight.w600),
          ),
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _periksaVerifikasi() async {
    if (_isLoading) return;

    setState(() => _isLoading = true);

    try {
      final currentUser = FirebaseAuth.instance.currentUser;

      if (currentUser == null) return;

      await currentUser.reload();

      final refreshedUser = FirebaseAuth.instance.currentUser;

      if (refreshedUser == null) return;

      if (refreshedUser.emailVerified) {
        await refreshedUser.getIdToken(true);
      } else {
        if (!mounted) return;

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Email belum terverifikasi. Silakan periksa kotak masuk Anda.',
              style: TextStyle(fontWeight: FontWeight.w600),
            ),
          ),
        );
      }
    } on FirebaseAuthException catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            e.message ?? 'Gagal memeriksa status verifikasi.',
            style: const TextStyle(fontWeight: FontWeight.w600),
          ),
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Gagal memeriksa verifikasi email.',
            style: TextStyle(fontWeight: FontWeight.w600),
          ),
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _keluar() async {
    if (_isLoading) return;

    try {
      // Coba nonaktifkan token sebelum mengakhiri sesi.
      // Logout tetap berjalan jika penonaktifan gagal.
      try {
        await MessagingService().deactivateCurrentDevice();
      } catch (e) {
        debugPrint('Deactivation FCM dilewati: $e');
      }

      await FirebaseAuth.instance.signOut();
    } catch (e) {
      debugPrint('Gagal keluar dari akun: $e');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF2962DF),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.mark_email_unread_outlined,
                      size: 64,
                      color: Color(0xFF2962DF),
                    ),
                    const SizedBox(height: 20),
                    const Text(
                      'VERIFIKASI EMAIL',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: Color(0xFF171A35),
                        fontSize: 21,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Silakan verifikasi alamat email Anda sebelum '
                      'mengakses aplikasi RAIDAS.',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: Color(0xFF778099),
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        height: 1.5,
                      ),
                    ),
                    const SizedBox(height: 12),
                    Text(
                      widget.user.email ?? '-',
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        color: Color(0xFF2962DF),
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: FilledButton(
                        onPressed: _isLoading ? null : _periksaVerifikasi,
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF2962DF),
                          foregroundColor: Colors.white,
                        ),
                        child: _isLoading
                            ? const SizedBox(
                                width: 21,
                                height: 21,
                                child: CircularProgressIndicator(
                                  color: Colors.white,
                                  strokeWidth: 2,
                                ),
                              )
                            : const Text(
                                'SAYA SUDAH VERIFIKASI',
                                style: TextStyle(
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                      ),
                    ),
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: OutlinedButton(
                        onPressed: _isLoading ? null : _kirimUlangVerifikasi,
                        child: const Text(
                          'KIRIM ULANG EMAIL',
                          style: TextStyle(
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextButton(
                      onPressed: _isLoading ? null : _keluar,
                      child: const Text(
                        'Keluar dari akun',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
