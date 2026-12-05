import 'package:flutter/material.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/logo.dart';
import 'package:raidas_mobile/services/messaging_service.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final TextEditingController _email = TextEditingController();
  final TextEditingController _pass = TextEditingController();

  bool _isLoading = false;
  bool _isPasswordVisible = false;

  @override
  void dispose() {
    _email.dispose();
    _pass.dispose();
    super.dispose();
  }

  Future<void> _masuk() async {
    if (_email.text.trim().isEmpty || _pass.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Email dan kata sandi wajib diisi.'),
        ),
      );
      return;
    }

    setState(() {
      _isLoading = true;
    });

    try {
      await FirebaseAuth.instance.signInWithEmailAndPassword(
        email: _email.text.trim(),
        password: _pass.text,
      );

      await MessagingService().registerCurrentDevice();

      // AuthGate akan otomatis menampilkan HomeShell.
    } on FirebaseAuthException catch (e) {
      String pesanError = 'Gagal masuk. Periksa koneksi Anda.';

      switch (e.code) {
        case 'user-not-found':
          pesanError = 'Email tidak terdaftar.';
          break;
        case 'wrong-password':
          pesanError = 'Kata sandi salah.';
          break;
        case 'invalid-email':
          pesanError = 'Format email tidak valid.';
          break;
        case 'invalid-credential':
          pesanError = 'Email atau kata sandi salah.';
          break;
        case 'network-request-failed':
          pesanError = 'Koneksi internet bermasalah.';
          break;
      }

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(pesanError),
          backgroundColor: Colors.redAccent,
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Terjadi kesalahan: $e'),
          backgroundColor: Colors.redAccent,
        ),
      );
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  InputDecoration _dec(String hint) {
    return InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(
        color: Color(0xFF718096),
      ),
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(
        horizontal: 14,
        vertical: 14,
      ),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(6),
        borderSide: BorderSide.none,
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(6),
        borderSide: BorderSide.none,
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(6),
        borderSide: const BorderSide(
          color: Color(0xFF2584C7),
          width: 1.5,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
        width: double.infinity,
        height: double.infinity,
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              Color(0xFF2A2D50),
              Color(0xFF000070),
            ],
            stops: [0, 0.55],
          ),
        ),
        child: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(24, 32, 24, 24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Logo(width: 60),
                const SizedBox(height: 24),
                Text(
                  'Selamat datang!',
                  style: mont(32, c: Colors.white),
                ),
                const SizedBox(height: 8),
                Text(
                  'Masuk untuk melihat kondisi saluran drainase.',
                  style: inter(
                    15,
                    c: Colors.white.withAlpha(217),
                  ),
                ),
                const SizedBox(height: 32),
                Container(
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(32),
                    gradient: const LinearGradient(
                      colors: [
                        C.navy2,
                        Color(0xFF2B3693),
                      ],
                    ),
                    boxShadow: const [
                      BoxShadow(
                        color: Color(0x4D00003C),
                        blurRadius: 24,
                        offset: Offset(0, 8),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Center(
                        child: Text(
                          'MASUK',
                          style: mont(24, c: Colors.white),
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Khusus operator RAIDAS',
                        style: inter(15, c: Colors.white),
                      ),
                      const SizedBox(height: 14),
                      Text(
                        'Email',
                        style: inter(
                          14,
                          w: FontWeight.w700,
                          c: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextField(
                        controller: _email,
                        keyboardType: TextInputType.emailAddress,
                        style: const TextStyle(
                          color: Color(0xFF182633),
                          fontSize: 14,
                        ),
                        cursorColor: const Color(0xFF2584C7),
                        decoration: _dec('email@example.com'),
                      ),
                      const SizedBox(height: 14),
                      Text(
                        'Kata sandi',
                        style: inter(
                          14,
                          w: FontWeight.w700,
                          c: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextField(
                        controller: _pass,
                        obscureText: !_isPasswordVisible,
                        style: const TextStyle(
                          color: Color(0xFF182633),
                          fontSize: 14,
                        ),
                        cursorColor: const Color(0xFF2584C7),
                        onSubmitted: (_) {
                          if (!_isLoading) _masuk();
                        },
                        decoration: _dec('Kata sandi').copyWith(
                          suffixIcon: IconButton(
                            onPressed: () {
                              setState(() {
                                _isPasswordVisible = !_isPasswordVisible;
                              });
                            },
                            icon: Icon(
                              _isPasswordVisible
                                  ? Icons.visibility_off_outlined
                                  : Icons.visibility_outlined,
                              color: const Color(0xFF5B6192),
                            ),
                            tooltip: _isPasswordVisible
                                ? 'Sembunyikan kata sandi'
                                : 'Lihat kata sandi',
                          ),
                        ),
                      ),
                      const SizedBox(height: 26),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton(
                          onPressed: _isLoading ? null : _masuk,
                          style: FilledButton.styleFrom(
                            backgroundColor: C.green,
                            padding: const EdgeInsets.symmetric(
                              vertical: 14,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(8),
                            ),
                          ),
                          child: _isLoading
                              ? const SizedBox(
                                  height: 20,
                                  width: 20,
                                  child: CircularProgressIndicator(
                                    color: Colors.white,
                                    strokeWidth: 2,
                                  ),
                                )
                              : Text(
                                  'MASUK',
                                  style: inter(
                                    14,
                                    w: FontWeight.w600,
                                    c: Colors.white,
                                  ),
                                ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
