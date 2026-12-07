import 'package:flutter/material.dart';

class BagianJudul extends StatelessWidget {
  final String judul;

  const BagianJudul({
    super.key,
    required this.judul,
  });

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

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
              color: colors.primary,
              borderRadius: BorderRadius.circular(5),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              judul,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: colors.onSurface,
                letterSpacing: 0.1,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
