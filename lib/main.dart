import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_auth/firebase_auth.dart';

import 'package:raidas_mobile/pages/login_page.dart';
import 'package:raidas_mobile/pages/home_shell.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/services/messaging_service.dart';

import 'firebase_options.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );

  await MessagingService().initialize();

  runApp(const RaidasApp());
}

class RaidasApp extends StatelessWidget {
  const RaidasApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'RAIDAS',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: C.navy,
          primary: C.navy,
        ),
        scaffoldBackgroundColor: C.page,
        textTheme: GoogleFonts.interTextTheme(),
      ),
      home: const AuthGate(),
    );
  }
}

class AuthGate extends StatelessWidget {
  const AuthGate({super.key});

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
          return const HomeShell();
        }

        return const LoginPage();
      },
    );
  }
}
