import 'package:flutter/material.dart';

class KartuPembaruan extends StatelessWidget {
  final String waktu;
  final bool adaData;

  const KartuPembaruan({
    super.key,
    required this.waktu,
    required this.adaData,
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
            const Text(
              'Waktu pembaruan',
              style: TextStyle(color: Colors.black54),
            ),
            const SizedBox(height: 5),
            Text(
              waktu,
              style: const TextStyle(
                fontSize: 19,
                fontWeight: FontWeight.bold,
                color: navy,
              ),
            ),
            const SizedBox(height: 15),
            LinearProgressIndicator(
              value: adaData ? 1 : 0,
              minHeight: 7,
              backgroundColor: const Color(0xFFE7ECF5),
              color: blue,
              borderRadius: BorderRadius.circular(10),
            ),
            const SizedBox(height: 8),
            Text(
              adaData
                  ? 'Data pemantauan berhasil diterima dari perangkat.'
                  : 'Menunggu data pertama dari perangkat.',
              style: const TextStyle(
                fontSize: 12,
                color: Colors.black54,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
