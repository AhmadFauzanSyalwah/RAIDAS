import 'package:flutter/material.dart';

import 'package:raidas_mobile/pages/dashboard_page.dart';
import 'package:raidas_mobile/pages/air_page.dart';
import 'package:raidas_mobile/pages/cahaya_page.dart';
import 'package:raidas_mobile/pages/ar_raidas_page.dart';
import 'package:raidas_mobile/pages/visual_terkini_page.dart';
import 'package:raidas_mobile/pages/riwayat_pemantauan_page.dart';
import 'package:raidas_mobile/pages/profile_page.dart';

import 'package:raidas_mobile/widgets/navigation/raidas_drawer_key.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _selectedIndex = 0;

  late final List<Widget> _pages = [
    const DashboardPage(),
    const AirPage(),
    const CahayaPage(),
    const SizedBox.shrink(),
    const VisualTerkiniPage(),
    const RiwayatPemantauanPage(),
    const ProfilePage(),
  ];

  final List<_MenuItem> _menuItems = const [
    _MenuItem(
      title: 'Dashboard',
      subtitle: 'Ringkasan pemantauan',
      icon: Icons.dashboard_outlined,
      selectedIcon: Icons.dashboard_rounded,
    ),
    _MenuItem(
      title: 'Pemantauan Air',
      subtitle: 'Ketinggian dan kekeruhan air',
      icon: Icons.water_drop_outlined,
      selectedIcon: Icons.water_drop_rounded,
    ),
    _MenuItem(
      title: 'Pemantauan Cahaya',
      subtitle: 'Intensitas dan status lampu',
      icon: Icons.light_mode_outlined,
      selectedIcon: Icons.light_mode_rounded,
    ),
    _MenuItem(
      title: 'Kamera AR',
      subtitle: 'Pindai marker logo RAIDAS',
      icon: Icons.view_in_ar_outlined,
      selectedIcon: Icons.view_in_ar_rounded,
    ),
    _MenuItem(
      title: 'Ambil Gambar',
      subtitle: 'Kamera dan analisis CNN',
      icon: Icons.camera_alt_outlined,
      selectedIcon: Icons.camera_alt_rounded,
    ),
    _MenuItem(
      title: 'Riwayat Pemantauan',
      subtitle: 'Data pemantauan sebelumnya',
      icon: Icons.history_rounded,
      selectedIcon: Icons.history_rounded,
    ),
    _MenuItem(
      title: 'Profil',
      subtitle: 'Informasi akun',
      icon: Icons.person_outline_rounded,
      selectedIcon: Icons.person_rounded,
    ),
  ];

  void _onItemTapped(int index) {
    if (index < 0 || index >= _pages.length) return;

    setState(() {
      // Lepaskan halaman AR ketika berpindah menu.
      if (_selectedIndex == 3 && index != 3) {
        _pages[3] = const SizedBox.shrink();
      }

      // Buat ulang halaman AR ketika menu AR dipilih.
      if (_selectedIndex != 3 && index == 3) {
        _pages[3] = const ArRaidasPage();
      }

      _selectedIndex = index;
    });

    Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      key: raidasDrawerKey,
      backgroundColor: theme.scaffoldBackgroundColor,
      drawer: Drawer(
        width: 300,
        backgroundColor: colors.surface,
        child: SafeArea(
          child: Column(
            children: [
              Container(
                width: double.infinity,
                padding: const EdgeInsets.fromLTRB(22, 28, 22, 24),
                decoration: BoxDecoration(
                  color: isDark
                      ? const Color(0xFF182633)
                      : const Color(0xFF123B63),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: 54,
                      height: 54,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: const Icon(
                        Icons.water_damage_outlined,
                        color: Colors.white,
                        size: 30,
                      ),
                    ),
                    const SizedBox(height: 16),
                    const Text(
                      'RAIDAS',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 1.2,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Drainase Cerdas',
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.78),
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 22, 20, 10),
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Text(
                    'MENU UTAMA',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 1,
                      color: colors.onSurfaceVariant,
                    ),
                  ),
                ),
              ),
              Expanded(
                child: ListView.builder(
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  itemCount: _menuItems.length,
                  itemBuilder: (context, index) {
                    final item = _menuItems[index];
                    final selected = _selectedIndex == index;

                    return Padding(
                      padding: const EdgeInsets.only(bottom: 5),
                      child: ListTile(
                        selected: selected,
                        selectedTileColor: colors.primary.withValues(
                          alpha: 0.10,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        leading: Icon(
                          selected ? item.selectedIcon : item.icon,
                          color: selected
                              ? colors.primary
                              : colors.onSurfaceVariant,
                        ),
                        title: Text(
                          item.title,
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight:
                                selected ? FontWeight.w700 : FontWeight.w500,
                            color: selected ? colors.primary : colors.onSurface,
                          ),
                        ),
                        subtitle: Text(
                          item.subtitle,
                          style: TextStyle(
                            fontSize: 11,
                            color: colors.onSurfaceVariant,
                          ),
                        ),
                        onTap: () => _onItemTapped(index),
                      ),
                    );
                  },
                ),
              ),
              Divider(
                height: 1,
                color: colors.outlineVariant,
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    Icon(
                      Icons.shield_outlined,
                      size: 18,
                      color: colors.onSurfaceVariant,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'RAIDAS – Drainase Cerdas',
                        style: TextStyle(
                          fontSize: 11,
                          color: colors.onSurfaceVariant,
                        ),
                      ),
                    ),
                    Text(
                      'v1.0.0',
                      style: TextStyle(
                        fontSize: 10,
                        color: colors.onSurfaceVariant,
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
  final String title;
  final String subtitle;
  final IconData icon;
  final IconData selectedIcon;

  const _MenuItem({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.selectedIcon,
  });
}
