import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final TextEditingController _name = TextEditingController();
  final TextEditingController _email = TextEditingController();
  final TextEditingController _pass = TextEditingController();
  final TextEditingController _confirmPass = TextEditingController();

  bool _isLoading = false;
  bool _isPasswordVisible = false;
  bool _isConfirmPasswordVisible = false;
  bool _isRegisterMode = false;

  static const Color _navy = Color(0xFF2962DF);
  static const Color _blue = Color(0xFF2962DF);
  static const Color _fieldColor = Color(0xFFE7EEFF);
  static const Color _textColor = Color(0xFF171A35);
  static const Color _mutedColor = Color(0xFF778099);

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _pass.dispose();
    _confirmPass.dispose();
    super.dispose();
  }

  void _gantiMode() {
    if (_isLoading) return;

    setState(() {
      _isRegisterMode = !_isRegisterMode;
      _pass.clear();
      _confirmPass.clear();
      _isPasswordVisible = false;
      _isConfirmPasswordVisible = false;
    });
  }

  void _tampilkanPesan(
    String pesan, {
    bool error = false,
  }) {
    if (!mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          pesan,
          style: const TextStyle(
            fontWeight: FontWeight.w600,
          ),
        ),
        backgroundColor: error ? Colors.redAccent : null,
      ),
    );
  }

  Future<void> _masuk() async {
    if (_email.text.trim().isEmpty || _pass.text.isEmpty) {
      _tampilkanPesan(
        'Email dan kata sandi wajib diisi.',
        error: true,
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      await FirebaseAuth.instance.signInWithEmailAndPassword(
        email: _email.text.trim(),
        password: _pass.text,
      );

      // AuthGate menangani registrasi token FCM
      // setelah sesi pengguna terdeteksi.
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
        case 'too-many-requests':
          pesanError = 'Terlalu banyak percobaan. Silakan coba kembali nanti.';
          break;
      }

      _tampilkanPesan(pesanError, error: true);
    } catch (e) {
      _tampilkanPesan(
        'Terjadi kesalahan saat masuk.',
        error: true,
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  // Mengirim email untuk mengatur ulang kata sandi.
  Future<void> _lupaKataSandi() async {
    final email = _email.text.trim();

    if (email.isEmpty) {
      _tampilkanPesan(
        'Masukkan email Anda terlebih dahulu.',
        error: true,
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      await FirebaseAuth.instance.sendPasswordResetEmail(
        email: email,
      );

      _tampilkanPesan(
        'Jika email terdaftar, tautan pengaturan ulang kata sandi '
        'akan dikirim. Periksa Inbox atau folder Spam.',
      );
    } on FirebaseAuthException catch (e) {
      String pesanError = 'Gagal mengirim email pemulihan kata sandi.';

      switch (e.code) {
        case 'invalid-email':
          pesanError = 'Format email tidak valid.';
          break;
        case 'user-not-found':
          pesanError = 'Email belum terdaftar.';
          break;
        case 'network-request-failed':
          pesanError = 'Koneksi internet bermasalah.';
          break;
        case 'too-many-requests':
          pesanError =
              'Terlalu banyak permintaan. Coba kembali beberapa saat lagi.';
          break;
      }

      _tampilkanPesan(pesanError, error: true);
    } catch (e) {
      _tampilkanPesan(
        'Terjadi kesalahan saat mengirim email pemulihan.',
        error: true,
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _daftarWarga() async {
    final nama = _name.text.trim();
    final email = _email.text.trim();
    final password = _pass.text;
    final konfirmasiPassword = _confirmPass.text;

    if (nama.isEmpty ||
        email.isEmpty ||
        password.isEmpty ||
        konfirmasiPassword.isEmpty) {
      _tampilkanPesan(
        'Semua kolom pendaftaran wajib diisi.',
        error: true,
      );
      return;
    }

    if (password.length < 6) {
      _tampilkanPesan(
        'Kata sandi minimal terdiri dari 6 karakter.',
        error: true,
      );
      return;
    }

    if (password != konfirmasiPassword) {
      _tampilkanPesan(
        'Konfirmasi kata sandi tidak sama.',
        error: true,
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final credential =
          await FirebaseAuth.instance.createUserWithEmailAndPassword(
        email: email,
        password: password,
      );

      final user = credential.user;

      if (user == null) {
        throw FirebaseAuthException(
          code: 'user-creation-failed',
          message: 'Akun gagal dibuat.',
        );
      }

      // Menyimpan nama pengguna pada profil Firebase.
      await user.updateDisplayName(nama);

      // Mengirim email verifikasi.
      await user.sendEmailVerification();

      if (!mounted) return;

      _tampilkanPesan(
        'Pendaftaran berhasil. Silakan periksa email Anda '
        'untuk melakukan verifikasi.',
      );

      // AuthGate menangani halaman verifikasi.
    } on FirebaseAuthException catch (e) {
      String pesanError = 'Pendaftaran gagal. Silakan coba kembali.';

      switch (e.code) {
        case 'email-already-in-use':
          pesanError = 'Email sudah terdaftar. Silakan masuk.';
          break;
        case 'invalid-email':
          pesanError = 'Format email tidak valid.';
          break;
        case 'weak-password':
          pesanError = 'Kata sandi terlalu lemah.';
          break;
        case 'network-request-failed':
          pesanError = 'Koneksi internet bermasalah.';
          break;
        case 'too-many-requests':
          pesanError = 'Terlalu banyak percobaan. Silakan coba kembali nanti.';
          break;
      }

      _tampilkanPesan(pesanError, error: true);
    } catch (e) {
      _tampilkanPesan(
        'Terjadi kesalahan saat membuat akun.',
        error: true,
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
          'SELAMAT DATANG!',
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
          '“Saluran tanpa sampah,\nRAIDAS solusinya”',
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
        fontWeight: FontWeight.w600,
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

  Widget _buildTextField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required IconData icon,
    TextInputType keyboardType = TextInputType.text,
    TextInputAction textInputAction = TextInputAction.next,
    bool obscureText = false,
    Widget? suffixIcon,
    ValueChanged<String>? onSubmitted,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildLabel(label),
        const SizedBox(height: 8),
        SizedBox(
          height: 48,
          child: TextField(
            controller: controller,
            keyboardType: keyboardType,
            textInputAction: textInputAction,
            autocorrect: false,
            obscureText: obscureText,
            style: const TextStyle(
              color: _textColor,
              fontSize: 13,
              fontWeight: FontWeight.w600,
            ),
            cursorColor: _blue,
            onSubmitted: onSubmitted,
            decoration: _inputDecoration(
              hint: hint,
              icon: icon,
              suffixIcon: suffixIcon,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildPasswordField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required bool visible,
    required VoidCallback onVisibilityChanged,
    ValueChanged<String>? onSubmitted,
  }) {
    return _buildTextField(
      controller: controller,
      label: label,
      hint: hint,
      icon: Icons.lock_outline_rounded,
      obscureText: !visible,
      textInputAction: TextInputAction.next,
      onSubmitted: onSubmitted,
      suffixIcon: IconButton(
        onPressed: onVisibilityChanged,
        icon: Icon(
          visible ? Icons.visibility_off_outlined : Icons.visibility_outlined,
          color: _mutedColor,
          size: 19,
        ),
        tooltip: visible ? 'Sembunyikan kata sandi' : 'Lihat kata sandi',
      ),
    );
  }

  // KARTU LOGIN DAN PENDAFTARAN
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
          Center(
            child: Text(
              _isRegisterMode ? 'DAFTAR AKUN BARU' : 'MASUK',
              style: const TextStyle(
                color: _navy,
                fontSize: 22,
                fontWeight: FontWeight.w800,
                letterSpacing: 1,
              ),
            ),
          ),
          const SizedBox(height: 6),
          Center(
            child: Text(
              _isRegisterMode
                  ? 'Buat akun untuk menggunakan RAIDAS'
                  : 'Khusus pengguna RAIDAS',
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: _mutedColor,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          const SizedBox(height: 24),
          if (_isRegisterMode) ...[
            _buildTextField(
              controller: _name,
              label: 'Nama lengkap',
              hint: 'Masukkan nama lengkap',
              icon: Icons.person_outline_rounded,
            ),
            const SizedBox(height: 17),
          ],
          _buildTextField(
            controller: _email,
            label: 'Email',
            hint: 'Masukkan email Anda',
            icon: Icons.email_outlined,
            keyboardType: TextInputType.emailAddress,
          ),
          const SizedBox(height: 17),
          _buildPasswordField(
            controller: _pass,
            label: 'Kata sandi',
            hint: 'Masukkan kata sandi',
            visible: _isPasswordVisible,
            onVisibilityChanged: () {
              setState(() {
                _isPasswordVisible = !_isPasswordVisible;
              });
            },
            onSubmitted: (_) {
              if (!_isRegisterMode && !_isLoading) {
                _masuk();
              }
            },
          ),

          // Tombol lupa kata sandi hanya muncul pada mode login.
          if (!_isRegisterMode) ...[
            const SizedBox(height: 5),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: _isLoading ? null : _lupaKataSandi,
                style: TextButton.styleFrom(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 2,
                    vertical: 5,
                  ),
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: const Text(
                  'Lupa Kata Sandi?',
                  style: TextStyle(
                    color: _blue,
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ),
          ],

          if (_isRegisterMode) ...[
            const SizedBox(height: 17),
            _buildPasswordField(
              controller: _confirmPass,
              label: 'Konfirmasi kata sandi',
              hint: 'Masukkan ulang kata sandi',
              visible: _isConfirmPasswordVisible,
              onVisibilityChanged: () {
                setState(() {
                  _isConfirmPasswordVisible = !_isConfirmPasswordVisible;
                });
              },
              onSubmitted: (_) {
                if (!_isLoading) _daftarWarga();
              },
            ),
          ],
          const SizedBox(height: 23),
          SizedBox(
            width: double.infinity,
            height: 48,
            child: FilledButton(
              onPressed:
                  _isLoading ? null : (_isRegisterMode ? _daftarWarga : _masuk),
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
                  : Text(
                      _isRegisterMode ? 'DAFTAR SEKARANG' : 'MASUK',
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.6,
                      ),
                    ),
            ),
          ),
          const SizedBox(height: 15),
          Center(
            child: Wrap(
              alignment: WrapAlignment.center,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Text(
                  _isRegisterMode
                      ? 'Sudah memiliki akun? '
                      : 'Belum memiliki akun? ',
                  style: const TextStyle(
                    color: _mutedColor,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                TextButton(
                  onPressed: _isLoading ? null : _gantiMode,
                  style: TextButton.styleFrom(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 4,
                      vertical: 4,
                    ),
                    minimumSize: Size.zero,
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                  child: Text(
                    _isRegisterMode ? 'Masuk' : 'Daftar Akun Baru',
                    style: const TextStyle(
                      color: _blue,
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
              ],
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
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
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
