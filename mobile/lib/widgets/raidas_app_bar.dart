import 'package:flutter/material.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/logo.dart';

// Warna biru disamakan dengan halaman login RAIDAS.
const Color _raidasBlue = Color(0xFF2962DF);

PreferredSizeWidget raidasAppBar(
  String title, {
  bool back = false,
  VoidCallback? onTitleLongPress,
}) {
  return AppBar(
    automaticallyImplyLeading: back,
    backgroundColor: _raidasBlue,
    foregroundColor: Colors.white,
    elevation: 0,
    flexibleSpace: const DecoratedBox(
      decoration: BoxDecoration(
        color: _raidasBlue,
      ),
    ),
    titleSpacing: back ? 0 : 16,
    title: GestureDetector(
      onLongPress: onTitleLongPress,
      child: Row(
        children: [
          if (!back) ...[
            const Logo(width: 34),
            const SizedBox(width: 10),
          ],
          Text(
            title,
            style: mont(
              18,
              c: Colors.white,
            ),
          ),
        ],
      ),
    ),
    actions: const [
      Padding(
        padding: EdgeInsets.only(right: 16),
        child: Icon(
          Icons.notifications_none,
          color: Colors.white,
          size: 26,
        ),
      ),
    ],
  );
}
