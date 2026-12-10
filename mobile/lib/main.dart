import 'package:flutter/material.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_auth/firebase_auth.dart';

import 'package:raidas_mobile/pages/login_page.dart';
import 'package:raidas_mobile/pages/home_shell.dart';
import 'package:raidas_mobile/theme/app_design_system.dart';
import 'package:raidas_mobile/theme/theme_controller.dart';
import 'package:raidas_mobile/services/messaging_service.dart';

import 'firebase_options.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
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

class AuthGate extends StatelessWidget {
  final ThemeController themeController;

  const AuthGate({
    super.key,
    required this.themeController,
  });

  @override
  Widget build(BuildContext context) {
    return StreamBuilder<User?>(
      stream: FirebaseAuth.instance.authStateChanges(),
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Scaffold(
            body: Center(
              child: CircularProgressIndicator(),
            ),
          );
        }

        if (snapshot.hasData) {
          return HomeShell(
            themeController: themeController,
          );
        }

        return const LoginPage();
      },
    );
  }
}
