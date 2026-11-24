import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:firebase_core/firebase_core.dart';

import 'package:raidas_mobile/pages/login_page.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'firebase_options.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );

  // CATATAN PENTING:
  // FirebaseDatabase.setPersistenceEnabled(true) TIDAK ADA di Flutter SDK.
  // Persistence Realtime Database di Android/iOS aktif otomatis.
  // Baris lama dihapus agar tidak compile error.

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
      home: const LoginPage(),
    );
  }
}