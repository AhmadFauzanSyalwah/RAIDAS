import 'package:flutter/material.dart';

class KartuSensor extends StatelessWidget {
  final IconData ikon;
  final String judul;
  final String nilai;
  final String satuan;
  final List<Widget> rincian;

  const KartuSensor({
    super.key,
    required this.ikon,
    required this.judul,
    required this.nilai,
    required this.satuan,
    required this.rincian,
  });

  static const Color navy = Color(0xFF142D59);
  static const Color blue = Color(0xFF2456A6);

  @override
  Widget build(BuildContext context) {
    return Card(
      elevation: 1,
      color: Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: const BorderSide(color: Color(0xFFE5EAF3)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(ikon, color: blue, size: 25),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    judul,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: navy,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            RichText(
              text: TextSpan(
                style: const TextStyle(
                  color: navy,
                  fontSize: 27,
                  fontWeight: FontWeight.bold,
                ),
                children: [
                  TextSpan(text: nilai),
                  TextSpan(
                    text: satuan,
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.normal,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            ...rincian,
          ],
        ),
      ),
    );
  }
}
