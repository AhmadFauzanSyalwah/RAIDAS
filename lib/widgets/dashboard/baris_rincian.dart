import 'package:flutter/material.dart';

class BarisRincian extends StatelessWidget {
  final String label;
  final String nilai;

  const BarisRincian({
    super.key,
    required this.label,
    required this.nilai,
  });

  static const Color navy = Color(0xFF142D59);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                color: Colors.black54,
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: navy,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
