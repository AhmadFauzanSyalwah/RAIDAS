import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';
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

  static const Color _navy = Color(0xFF2962DF);
  static const Color _blue = Color(0xFF2962DF);
  static const Color _fieldColor = Color(0xFFE7EEFF);
  static const Color _textColor = Color(0xFF171A35);
  static const Color _mutedColor = Color(0xFF778099);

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

    setState(() => _isLoading = true);

    try {
      await FirebaseAuth.instance.signInWithEmailAndPassword(
        email: _email.text.trim(),
        password: _pass.text,
      );

      await MessagingService().registerCurrentDevice();

      // AuthGate akan otomatis menampilkan halaman utama.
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
        setState(() => _isLoading = false);
      }
    }
  }

  // BRANDING RAIDAS
  Widget _buildBranding() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Image.asset(
          'assets/LOGO_RAIDAS.png',
          width: 48,
          height: 48,
          fit: BoxFit.contain,
          color: Colors.white,
          colorBlendMode: BlendMode.srcIn,
        ),
        const SizedBox(height: 12),
        const Text(
          'Selamat datang!',
          textAlign: TextAlign.left,
          style: TextStyle(
            color: Colors.white,
            fontSize: 25,
            fontWeight: FontWeight.w800,
            letterSpacing: -0.5,
          ),
        ),
        const SizedBox(height: 8),
        Container(
          width: 58,
          height: 3,
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(10),
          ),
        ),
        const SizedBox(height: 11),
        const Text(
          '“Saluran tanpa sampah,\nRaidas solusinya”',
          textAlign: TextAlign.left,
          style: TextStyle(
            color: Color(0xFFE5E9FF),
            fontSize: 13,
            fontWeight: FontWeight.w600,
            fontStyle: FontStyle.italic,
            height: 1.45,
          ),
        ),
      ],
    );
  }

  Widget _buildLabel(String text) {
    return Text(
      text,
      style: const TextStyle(
        color: _textColor,
        fontSize: 12,
        fontWeight: FontWeight.w700,
      ),
    );
  }

  InputDecoration _inputDecoration({
    required String hint,
    required IconData icon,
    Widget? suffixIcon,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(
        color: _mutedColor,
        fontSize: 13,
      ),
      prefixIcon: Icon(
        icon,
        color: _navy,
        size: 19,
      ),
      suffixIcon: suffixIcon,
      filled: true,
      fillColor: _fieldColor,
      isDense: true,
      contentPadding: const EdgeInsets.symmetric(
        horizontal: 14,
        vertical: 14,
      ),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(11),
        borderSide: BorderSide.none,
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(11),
        borderSide: BorderSide.none,
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(11),
        borderSide: const BorderSide(
          color: _blue,
          width: 1.6,
        ),
      ),
    );
  }

  // KARTU LOGIN
  Widget _buildLoginCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: const Color(0xFFE6E9F2),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.15),
            blurRadius: 22,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Center(
            child: Text(
              'MASUK',
              style: TextStyle(
                color: _navy,
                fontSize: 22,
                fontWeight: FontWeight.w800,
                letterSpacing: 1,
              ),
            ),
          ),
          const SizedBox(height: 6),
          const Center(
            child: Text(
              'Khusus operator RAIDAS',
              style: TextStyle(
                color: _mutedColor,
                fontSize: 12,
              ),
            ),
          ),
          const SizedBox(height: 24),
          _buildLabel('Email'),
          const SizedBox(height: 8),
          SizedBox(
            height: 48,
            child: TextField(
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              autocorrect: false,
              style: const TextStyle(
                color: _textColor,
                fontSize: 13,
              ),
              cursorColor: _blue,
              decoration: _inputDecoration(
                hint: 'Masukkan email Anda',
                icon: Icons.person_outline_rounded,
              ),
            ),
          ),
          const SizedBox(height: 17),
          _buildLabel('Kata sandi'),
          const SizedBox(height: 8),
          SizedBox(
            height: 48,
            child: TextField(
              controller: _pass,
              obscureText: !_isPasswordVisible,
              textInputAction: TextInputAction.done,
              style: const TextStyle(
                color: _textColor,
                fontSize: 13,
              ),
              cursorColor: _blue,
              onSubmitted: (_) {
                if (!_isLoading) _masuk();
              },
              decoration: _inputDecoration(
                hint: 'Masukkan kata sandi',
                icon: Icons.lock_outline_rounded,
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
                    color: _mutedColor,
                    size: 19,
                  ),
                  tooltip: _isPasswordVisible
                      ? 'Sembunyikan kata sandi'
                      : 'Lihat kata sandi',
                ),
              ),
            ),
          ),
          const SizedBox(height: 23),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: FilledButton(
              onPressed: _isLoading ? null : _masuk,
              style: FilledButton.styleFrom(
                backgroundColor: _blue,
                foregroundColor: Colors.white,
                disabledBackgroundColor: _blue.withValues(alpha: 0.5),
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(11),
                ),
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
                      'MASUK',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.6,
                      ),
                    ),
            ),
          ),
        ],
      ),
    );
  }

  // FOOTER
  Widget _buildFooter() {
    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: Divider(
                color: Colors.white.withValues(alpha: 0.25),
              ),
            ),
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 13),
              child: Text(
                'RAIDAS',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 1,
                ),
              ),
            ),
            Expanded(
              child: Divider(
                color: Colors.white.withValues(alpha: 0.25),
              ),
            ),
          ],
        ),
        const SizedBox(height: 9),
        const Text(
          'Sistem Pemantauan Drainase',
          textAlign: TextAlign.center,
          style: TextStyle(
            color: Color(0xFFDDE2FF),
            fontSize: 12,
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      // Seluruh latar layar menggunakan navy.
      backgroundColor: _navy,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            final horizontalPadding = constraints.maxWidth < 360 ? 18.0 : 24.0;

            return SingleChildScrollView(
              keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  minHeight: constraints.maxHeight,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // BRANDING DI ATAS BACKGROUND NAVY.
                    Padding(
                      padding: const EdgeInsets.fromLTRB(
                        28,
                        25,
                        28,
                        27,
                      ),
                      child: _buildBranding(),
                    ),

                    const SizedBox(height: 20),

                    // KARTU LOGIN.
                    Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: horizontalPadding,
                      ),
                      child: Center(
                        child: ConstrainedBox(
                          constraints: const BoxConstraints(
                            maxWidth: 440,
                          ),
                          child: _buildLoginCard(),
                        ),
                      ),
                    ),

                    const SizedBox(height: 23),

                    // FOOTER DI ATAS LATAR NAVY.
                    Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: horizontalPadding,
                      ),
                      child: Center(
                        child: ConstrainedBox(
                          constraints: const BoxConstraints(
                            maxWidth: 440,
                          ),
                          child: _buildFooter(),
                        ),
                      ),
                    ),

                    const SizedBox(height: 24),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}
