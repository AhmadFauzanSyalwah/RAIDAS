import 'package:flutter/material.dart';

class Logo extends StatelessWidget {
  const Logo({super.key, required this.width});
  final double width;

  @override
  Widget build(BuildContext context) {
    return Image.asset(
      'assets/logo.png',
      width: width,
      errorBuilder: (_, __, ___) =>
          Icon(Icons.water_drop, color: Colors.white, size: width),
    );
  }
}
