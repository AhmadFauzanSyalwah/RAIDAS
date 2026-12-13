import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:raidas_mobile/theme/theme_controller.dart';
import 'package:raidas_mobile/widgets/profile/interval_pemantauan_card.dart';
import 'package:raidas_mobile/services/user_role_service.dart';
import 'package:raidas_mobile/services/messaging_service.dart';

import '../widgets/navigation/raidas_drawer_key.dart';

class ProfilePage extends StatelessWidget {
  final ThemeController themeController;
  final RaidasUserRole role;

  const ProfilePage({
    super.key,
    required this.themeController,
    required this.role,
  });

  bool get _isAdmin => role == RaidasUserRole.admin;

  Future<void> _logout(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(18),
        ),
        title: const Text('Keluar dari akun?'),
        content: const Text(
          'Anda akan keluar dari aplikasi RAIDAS.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (confirmed != true) return;

    try {
      // Menonaktifkan token FCM sebelum logout.
      // Jika gagal, proses logout tetap dilanjutkan.
      try {
        await MessagingService().deactivateCurrentDevice();
      } catch (e) {
        debugPrint('Deactivation FCM dilewati: $e');
      }

      // Mengakhiri sesi Firebase Auth.
      await FirebaseAuth.instance.signOut();
    } catch (e) {
      if (!context.mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Gagal logout: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  Widget _judulBagian(
    BuildContext context,
    String judul,
    String deskripsi,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          judul,
          style: TextStyle(
            color: colors.onSurface,
            fontSize: 17,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: 5),
        Text(
          deskripsi,
          style: TextStyle(
            color: colors.onSurfaceVariant,
            fontSize: 12,
            height: 1.4,
          ),
        ),
      ],
    );
  }

  Widget _kartu({
    required BuildContext context,
    required Widget child,
  }) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: colors.outlineVariant,
        ),
        boxShadow: [
          BoxShadow(
            color: colors.shadow.withValues(
              alpha: isDark ? 0.16 : 0.035,
            ),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: child,
    );
  }

  Widget _infoTile({
    required BuildContext context,
    required IconData icon,
    required String judul,
    required String nilai,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Container(
          width: 42,
          height: 42,
          decoration: BoxDecoration(
            color: colors.primary.withValues(alpha: 0.09),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(
            icon,
            color: colors.primary,
            size: 21,
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                judul,
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                  fontSize: 12,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                nilai,
                style: TextStyle(
                  color: colors.onSurface,
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _pengaturanTema(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return AnimatedBuilder(
      animation: themeController,
      builder: (context, child) {
        final selectedMode = themeController.themeMode;

        return _kartu(
          context: context,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(
                    Icons.palette_outlined,
                    color: colors.primary,
                    size: 22,
                  ),
                  const SizedBox(width: 10),
                  Text(
                    'Tema Aplikasi',
                    style: TextStyle(
                      color: colors.onSurface,
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 7),
              Text(
                'Pilih tampilan RAIDAS sesuai preferensi Anda.',
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                  fontSize: 12,
                ),
              ),
              const SizedBox(height: 16),
              RadioGroup<ThemeMode>(
                groupValue: selectedMode,
                onChanged: (mode) {
                  if (mode != null) {
                    themeController.setThemeMode(mode);
                  }
                },
                child: Column(
                  children: [
                    _pilihanTema(
                      context,
                      mode: ThemeMode.light,
                      judul: 'Terang',
                      deskripsi: 'Gunakan tampilan terang.',
                      icon: Icons.light_mode_rounded,
                    ),
                    const Divider(height: 12),
                    _pilihanTema(
                      context,
                      mode: ThemeMode.dark,
                      judul: 'Gelap',
                      deskripsi: 'Gunakan tampilan gelap.',
                      icon: Icons.dark_mode_rounded,
                    ),
                    const Divider(height: 12),
                    _pilihanTema(
                      context,
                      mode: ThemeMode.system,
                      judul: 'Ikuti Sistem',
                      deskripsi: 'Sesuaikan dengan tema perangkat.',
                      icon: Icons.settings_brightness_rounded,
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _pilihanTema(
    BuildContext context, {
    required ThemeMode mode,
    required String judul,
    required String deskripsi,
    required IconData icon,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Material(
      color: Colors.transparent,
      child: RadioListTile<ThemeMode>(
        value: mode,
        contentPadding: EdgeInsets.zero,
        activeColor: colors.primary,
        title: Text(
          judul,
          style: TextStyle(
            color: colors.onSurface,
            fontSize: 13,
            fontWeight: FontWeight.w700,
          ),
        ),
        subtitle: Text(
          deskripsi,
          style: TextStyle(
            color: colors.onSurfaceVariant,
            fontSize: 11,
          ),
        ),
        secondary: Icon(
          icon,
          color: colors.primary,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final user = FirebaseAuth.instance.currentUser;

    final displayName = user?.displayName?.trim().isNotEmpty == true
        ? user!.displayName!.trim()
        : 'Operator RAIDAS';

    final email = user?.email ?? '-';

    const raidasBlue = Color(0xFF2962DF);
    final appBarColor = isDark ? colors.surface : raidasBlue;
    final appBarForeground = isDark ? colors.onSurface : Colors.white;

    final systemOverlayStyle = SystemUiOverlayStyle(
      statusBarColor: appBarColor,
      statusBarIconBrightness: Brightness.light,
      statusBarBrightness: Brightness.dark,
    );

    return Scaffold(
      backgroundColor: Theme.of(context).scaffoldBackgroundColor,
      appBar: AppBar(
        backgroundColor: appBarColor,
        foregroundColor: appBarForeground,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        systemOverlayStyle: systemOverlayStyle,
        leading: IconButton(
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
          icon: Icon(
            Icons.menu_rounded,
            color: appBarForeground,
          ),
          tooltip: 'Buka menu',
        ),
        title: Text(
          'Profil',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: appBarForeground,
          ),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 18, 16, 28),
        children: [
          _kartu(
            context: context,
            child: Column(
              children: [
                Container(
                  width: 82,
                  height: 82,
                  decoration: BoxDecoration(
                    color: colors.primary.withValues(alpha: 0.09),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    Icons.person_rounded,
                    size: 44,
                    color: colors.primary,
                  ),
                ),
                const SizedBox(height: 15),
                Text(
                  displayName,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontSize: 19,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 7),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 13,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: colors.primary.withValues(alpha: 0.09),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.verified_user_outlined,
                        size: 14,
                        color: colors.primary,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        _isAdmin ? 'Administrator RAIDAS' : 'Warga RAIDAS',
                        style: TextStyle(
                          color: colors.primary,
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          _judulBagian(
            context,
            'Informasi Akun',
            'Informasi identitas pengguna aplikasi.',
          ),
          const SizedBox(height: 12),
          _kartu(
            context: context,
            child: Column(
              children: [
                _infoTile(
                  context: context,
                  icon: Icons.person_outline_rounded,
                  judul: 'Nama',
                  nilai: displayName,
                ),
                Divider(
                  height: 30,
                  color: colors.outlineVariant,
                ),
                _infoTile(
                  context: context,
                  icon: Icons.email_outlined,
                  judul: 'Email',
                  nilai: email,
                ),
                Divider(
                  height: 30,
                  color: colors.outlineVariant,
                ),
                _infoTile(
                  context: context,
                  icon: Icons.verified_user_outlined,
                  judul: 'Peran',
                  nilai: _isAdmin ? 'Admin' : 'Warga',
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          _judulBagian(
            context,
            'Pengaturan Sistem',
            'Atur tampilan dan konfigurasi pemantauan perangkat RAIDAS.',
          ),
          const SizedBox(height: 12),
          _pengaturanTema(context),
          if (_isAdmin) ...[
            const SizedBox(height: 14),
            const IntervalPemantauanCard(),
          ],
          const SizedBox(height: 24),
          _judulBagian(
            context,
            'Akun',
            'Pengaturan akses akun aplikasi.',
          ),
          const SizedBox(height: 12),
          _kartu(
            context: context,
            child: SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: () => _logout(context),
                icon: const Icon(Icons.logout_rounded),
                label: const Text(
                  'Keluar dari Akun',
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                  ),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: colors.error,
                  side: BorderSide(
                    color: colors.error.withValues(alpha: 0.4),
                  ),
                  padding: const EdgeInsets.symmetric(
                    vertical: 15,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: 26),
          Center(
            child: Text(
              'RAIDAS • Sistem Pemantauan Drainase',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: colors.onSurfaceVariant,
                fontSize: 11,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
