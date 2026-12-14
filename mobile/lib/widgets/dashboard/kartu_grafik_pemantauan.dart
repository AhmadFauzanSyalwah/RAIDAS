
import 'package:flutter/material.dart';

class KartuGrafikPemantauan extends StatelessWidget {
  const KartuGrafikPemantauan({super.key});

  static const Color navy = Color(0xFF2962DF);
  static const Color muted = Color(0xFF5B6192);

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: const Color(0xFFE5E7F2),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Grafik Pemantauan 24 Jam',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: navy,
            ),
          ),
          const SizedBox(height: 14),
          const Row(
            children: [
              _LegendaGrafik(
                warna: navy,
                judul: 'Ketinggian air',
              ),
              SizedBox(width: 16),
              _LegendaGrafik(
                warna: Colors.orange,
                judul: 'Kekeruhan (ADC)',
              ),
            ],
          ),
          const SizedBox(height: 16),
          Container(
            width: double.infinity,
            height: 170,
            decoration: BoxDecoration(
              color: const Color(0xFFF5F6FB),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(
                  Icons.show_chart_rounded,
                  size: 42,
                  color: muted,
                ),
                SizedBox(height: 10),
                Text(
                  'Grafik belum tersedia',
                  style: TextStyle(
                    color: muted,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                SizedBox(height: 4),
                Text(
                  'Data pemantauan akan ditampilkan di sini',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 11,
                    color: muted,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          const Align(
            alignment: Alignment.centerRight,
            child: Text(
              'Rentang waktu: 24 jam terakhir',
              style: TextStyle(
                fontSize: 11,
                color: muted,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _LegendaGrafik extends StatelessWidget {
  static const Color muted = Color(0xFF5B6192);

  final Color warna;
  final String judul;

  const _LegendaGrafik({
    required this.warna,
    required this.judul,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 9,
          height: 9,
          decoration: BoxDecoration(
            color: warna,
            shape: BoxShape.circle,
          ),
        ),
        const SizedBox(width: 5),
        Text(
          judul,
          style: const TextStyle(
            fontSize: 10,
            color: muted,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }
}
