
import 'package:flutter/material.dart';

class BagianJudul extends StatelessWidget {
  final String judul;

  const BagianJudul({
    super.key,
    required this.judul,
  });

  static const Color navy = Color(0xFF142D59);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 18, bottom: 10),
      child: Text(
        judul,
        style: const TextStyle(
          fontSize: 18,
          fontWeight: FontWeight.bold,
          color: navy,
        ),
      ),
    );
  }
}
