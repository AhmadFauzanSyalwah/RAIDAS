import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import 'package:raidas_mobile/pages/dashboard_page.dart';
import 'package:raidas_mobile/pages/air_page.dart';
import 'package:raidas_mobile/pages/cahaya_page.dart';
import 'package:raidas_mobile/pages/ar_raidas_page.dart';
import 'package:raidas_mobile/pages/visual_terkini_page.dart';
import 'package:raidas_mobile/pages/riwayat_pemantauan_page.dart';
import 'package:raidas_mobile/pages/profile_page.dart';
import 'package:raidas_mobile/pages/pengaduan_page.dart';
import 'package:raidas_mobile/theme/theme_controller.dart';
import 'package:raidas_mobile/services/user_role_service.dart';
import 'package:raidas_mobile/theme/app_theme.dart';

import 'package:raidas_mobile/widgets/navigation/raidas_drawer_key.dart';

const Color _raidasBlue = Color(0xFF2962DF);

class HomeShell extends StatefulWidget {
  final ThemeController themeController;
  final RaidasUserRole role;

  const HomeShell({
    super.key,
    required this.themeController,
    required this.role,
  });

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _selectedIndex = 0;

  late final List<Widget> _pages = [
    const DashboardPage(),
    const AirPage(),
    CahayaPage(role: widget.role),
    const SizedBox.shrink(),
    VisualTerkiniPage(role: widget.role),
    const RiwayatPemantauanPage(),
    ProfilePage(
      themeController: widget.themeController,
      role: widget.role,
    ),
    const PengaduanPage(),
  ];

  late final List<_MenuItem> _menuItems = [
    const _MenuItem(
      pageIndex: 0,
      title: 'Dashboard',
      subtitle: 'Ringkasan pemantauan',
      icon: Icons.dashboard_outlined,
      selectedIcon: Icons.dashboard_rounded,
    ),
    const _MenuItem(
      pageIndex: 1,
      title: 'Pemantauan Air',
      subtitle: 'Ketinggian dan kekeruhan air',
      icon: Icons.water_drop_outlined,
      selectedIcon: Icons.water_drop_rounded,
    ),
    const _MenuItem(
      pageIndex: 2,
      title: 'Pemantauan Cahaya',
      subtitle: 'Intensitas dan status lampu',
      icon: Icons.light_mode_outlined,
      selectedIcon: Icons.light_mode_rounded,
    ),
    const _MenuItem(
      pageIndex: 3,
      title: 'Kamera AR',
      subtitle: 'Pindai marker logo RAIDAS',
      icon: Icons.view_in_ar_outlined,
      selectedIcon: Icons.view_in_ar_rounded,
    ),
    const _MenuItem(
      pageIndex: 4,
      title: 'Visual Terkini',
      subtitle: 'Gambar terbaru dan hasil analisis CNN',
      icon: Icons.camera_alt_outlined,
      selectedIcon: Icons.camera_alt_rounded,
    ),
    const _MenuItem(
      pageIndex: 5,
      title: 'Riwayat Pemantauan',
      subtitle: 'Data pemantauan sebelumnya',
      icon: Icons.history_rounded,
      selectedIcon: Icons.history_rounded,
    ),
    _MenuItem(
      pageIndex: 6,
      title: 'Profil',
      subtitle: widget.role == RaidasUserRole.admin
          ? 'Informasi akun dan interval'
          : 'Informasi akun',
      icon: Icons.person_outline_rounded,
      selectedIcon: Icons.person_rounded,
    ),
    const _MenuItem(
      pageIndex: 7,
      title: 'Pengaduan Warga',
      subtitle: 'Laporkan kondisi drainase',
      icon: Icons.report_gmailerrorred_outlined,
      selectedIcon: Icons.report_rounded,
    ),
  ];

  void _onItemTapped(int pageIndex) {
    if (pageIndex < 0 || pageIndex >= _pages.length) return;

    setState(() {
      if (_selectedIndex == 3 && pageIndex != 3) {
        _pages[3] = const SizedBox.shrink();
      }

      if (_selectedIndex != 3 && pageIndex == 3) {
        _pages[3] = const ArRaidasPage();
      }

      _selectedIndex = pageIndex;
    });

    Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final activeBackground = isDark ? const Color(0xFF263F5B) : _raidasBlue;
    final activeColor = isDark ? const Color(0xFF69B8F0) : _raidasBlue;
    final activeTextColor = isDark ? const Color(0xFFB9DEFF) : _raidasBlue;
    final drawerHeaderColor = isDark ? const Color(0xFF10143A) : _raidasBlue;

    return Scaffold(
      key: raidasDrawerKey,
      backgroundColor: theme.scaffoldBackgroundColor,
      drawer: Drawer(
        width: 310,
        backgroundColor: colors.surface,
        elevation: 0,
        child: SafeArea(
          child: Column(
            children: [
              // HEADER SIDEBAR
              Container(
                width: double.infinity,
                padding: const EdgeInsets.fromLTRB(22, 26, 22, 24),
                decoration: BoxDecoration(
                  color: drawerHeaderColor,
                  borderRadius: const BorderRadius.only(
                    bottomRight: Radius.circular(22),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 54,
                          height: 54,
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(
                              color: Colors.white.withValues(alpha: 0.20),
                            ),
                          ),
                          padding: const EdgeInsets.all(8),
                          child: Image.asset(
                            'assets/LOGO_RAIDAS.png',
                            fit: BoxFit.contain,
                            color: Colors.white,
                            colorBlendMode: BlendMode.srcIn,
                            filterQuality: FilterQuality.high,
                            errorBuilder: (context, error, stackTrace) {
                              return const Icon(
                                Icons.water_damage_outlined,
                                color: Colors.white,
                                size: 30,
                              );
                            },
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'RAIDAS',
                                style: mont(
                                  18,
                                  c: Colors.white,
                                ),
                              ),
                              const SizedBox(height: 3),
                              Text(
                                'Drainase Cerdas',
                                style: GoogleFonts.montserrat(
                                  color: const Color(0xFFDCE7FF),
                                  fontSize: 12,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 11,
                        vertical: 7,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.sensors_rounded,
                            size: 14,
                            color: Color(0xFF8DE7C0),
                          ),
                          const SizedBox(width: 7),
                          Text(
                            'Sistem Pemantauan',
                            style: GoogleFonts.inter(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              // JUDUL MENU
              Padding(
                padding: const EdgeInsets.fromLTRB(22, 23, 20, 12),
                child: Row(
                  children: [
                    Text(
                      'MENU UTAMA',
                      style: GoogleFonts.inter(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 1.3,
                        color: colors.onSurfaceVariant,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Divider(
                        color: colors.outlineVariant.withValues(alpha: 0.7),
                        height: 1,
                      ),
                    ),
                  ],
                ),
              ),

              // DAFTAR MENU
              Expanded(
                child: ListView.builder(
                  padding: const EdgeInsets.symmetric(horizontal: 13),
                  itemCount: _menuItems.length,
                  itemBuilder: (context, index) {
                    final item = _menuItems[index];
                    final selected = _selectedIndex == item.pageIndex;

                    return Padding(
                      padding: const EdgeInsets.only(bottom: 5),
                      child: Material(
                        color: selected ? activeBackground : Colors.transparent,
                        borderRadius: BorderRadius.circular(13),
                        child: InkWell(
                          borderRadius: BorderRadius.circular(13),
                          onTap: () => _onItemTapped(item.pageIndex),
                          child: Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 11,
                              vertical: 11,
                            ),
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(13),
                              border: selected
                                  ? Border.all(
                                      color: activeColor.withValues(
                                        alpha: 0.25,
                                      ),
                                    )
                                  : null,
                            ),
                            child: Row(
                              children: [
                                Container(
                                  width: 40,
                                  height: 40,
                                  decoration: BoxDecoration(
                                    color: selected
                                        ? activeColor
                                        : colors.onSurface.withValues(
                                            alpha: 0.045,
                                          ),
                                    borderRadius: BorderRadius.circular(11),
                                  ),
                                  child: Icon(
                                    selected ? item.selectedIcon : item.icon,
                                    size: 21,
                                    color: selected
                                        ? (isDark
                                            ? const Color(0xFF102033)
                                            : Colors.white)
                                        : colors.onSurfaceVariant,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item.title,
                                        style: GoogleFonts.inter(
                                          fontSize: 13,
                                          fontWeight: selected
                                              ? FontWeight.w700
                                              : FontWeight.w600,
                                          color: selected
                                              ? (isDark
                                                  ? activeTextColor
                                                  : Colors.white)
                                              : colors.onSurface,
                                        ),
                                      ),
                                      const SizedBox(height: 3),
                                      Text(
                                        item.subtitle,
                                        style: GoogleFonts.inter(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w600,
                                          color: selected
                                              ? (isDark
                                                  ? const Color(0xFFA6B9CC)
                                                  : const Color(0xFFDCE7FF))
                                              : colors.onSurfaceVariant,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                if (selected)
                                  Container(
                                    width: 6,
                                    height: 6,
                                    decoration: BoxDecoration(
                                      color:
                                          isDark ? activeColor : Colors.white,
                                      shape: BoxShape.circle,
                                    ),
                                  ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ),

              // FOOTER SIDEBAR
              Container(
                padding: const EdgeInsets.fromLTRB(19, 13, 19, 15),
                decoration: BoxDecoration(
                  border: Border(
                    top: BorderSide(
                      color: colors.outlineVariant,
                      width: 0.8,
                    ),
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 34,
                      height: 34,
                      decoration: BoxDecoration(
                        color: colors.primary.withValues(alpha: 0.09),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Icon(
                        Icons.shield_outlined,
                        size: 18,
                        color: colors.primary,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'RAIDAS',
                            style: GoogleFonts.montserrat(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: colors.onSurface,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'Drainase Cerdas',
                            style: GoogleFonts.inter(
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                              color: colors.onSurfaceVariant,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 9,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: colors.onSurface.withValues(alpha: 0.05),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'v1.0.0',
                        style: GoogleFonts.inter(
                          fontSize: 10,
                          fontWeight: FontWeight.w600,
                          color: colors.onSurfaceVariant,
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
      body: IndexedStack(
        index: _selectedIndex,
        children: _pages,
      ),
    );
  }
}

class _MenuItem {
  final int pageIndex;
  final String title;
  final String subtitle;
  final IconData icon;
  final IconData selectedIcon;

  const _MenuItem({
    required this.pageIndex,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.selectedIcon,
  });
}
