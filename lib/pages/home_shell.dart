import 'package:flutter/material.dart';
import 'package:raidas_mobile/pages/dashboard_page.dart';
import 'package:raidas_mobile/pages/air_page.dart';
import 'package:raidas_mobile/pages/cahaya_page.dart';
import 'package:raidas_mobile/pages/visual_terkini_page.dart';
import 'package:raidas_mobile/pages/riwayat_pemantauan_page.dart';
import 'package:raidas_mobile/pages/profile_page.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _selectedIndex = 0;

  final List<Widget> _pages = const [
    DashboardPage(),
    AirPage(),
    CahayaPage(),
    VisualTerkiniPage(),
    RiwayatPemantauanPage(),
    ProfilePage(),
  ];

  void _onItemTapped(int index) {
    setState(() {
      _selectedIndex = index;
    });
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final Color backgroundColor =
        isDark ? const Color(0xFF182633) : Colors.white;

    final Color activeColor =
        isDark ? const Color(0xFF69B8F0) : const Color(0xFF123B63);

    final Color inactiveColor =
        isDark ? const Color(0xFF9AAABD) : const Color(0xFF718096);

    return Scaffold(
      body: IndexedStack(
        index: _selectedIndex,
        children: _pages,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _selectedIndex,
        onDestinationSelected: _onItemTapped,
        backgroundColor: backgroundColor,
        surfaceTintColor: Colors.transparent,
        indicatorColor: activeColor.withValues(alpha: 0.15),
        elevation: 0,
        labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
        destinations: [
          NavigationDestination(
            icon: Icon(
              Icons.dashboard_outlined,
              color: inactiveColor,
            ),
            selectedIcon: Icon(
              Icons.dashboard_rounded,
              color: activeColor,
            ),
            label: 'Dashboard',
          ),
          NavigationDestination(
            icon: Icon(
              Icons.water_drop_outlined,
              color: inactiveColor,
            ),
            selectedIcon: Icon(
              Icons.water_drop_rounded,
              color: activeColor,
            ),
            label: 'Air',
          ),
          NavigationDestination(
            icon: Icon(
              Icons.light_mode_outlined,
              color: inactiveColor,
            ),
            selectedIcon: Icon(
              Icons.light_mode_rounded,
              color: activeColor,
            ),
            label: 'Cahaya',
          ),
          NavigationDestination(
            icon: Icon(
              Icons.camera_alt_outlined,
              color: inactiveColor,
            ),
            selectedIcon: Icon(
              Icons.camera_alt_rounded,
              color: activeColor,
            ),
            label: 'Kamera',
          ),
          NavigationDestination(
            icon: Icon(
              Icons.history_rounded,
              color: inactiveColor,
            ),
            selectedIcon: Icon(
              Icons.history_rounded,
              color: activeColor,
            ),
            label: 'Riwayat',
          ),
          NavigationDestination(
            icon: Icon(
              Icons.person_outline_rounded,
              color: inactiveColor,
            ),
            selectedIcon: Icon(
              Icons.person_rounded,
              color: activeColor,
            ),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
