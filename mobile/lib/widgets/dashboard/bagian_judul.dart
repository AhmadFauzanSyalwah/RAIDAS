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
        top: 18,
        bottom: 12,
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
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: colors.onSurface,
                letterSpacing: 0.1,
                height: 1.35,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
