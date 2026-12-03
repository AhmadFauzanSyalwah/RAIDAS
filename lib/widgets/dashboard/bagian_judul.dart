import 'package:flutter/material.dart';

class BagianJudul extends StatelessWidget {
  final String judul;

  const BagianJudul({
    super.key,
    required this.judul,
  });

  static const Color navy = Color(0xFF00007A);
  static const Color blue = Color(0xFF0000CC);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(
        top: 20,
        bottom: 11,
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Container(
            width: 4,
            height: 21,
            decoration: BoxDecoration(
              color: blue,
              borderRadius: BorderRadius.circular(5),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              judul,
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: navy,
                letterSpacing: 0.1,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
