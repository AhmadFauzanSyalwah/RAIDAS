import 'package:flutter/material.dart';

class KartuCahaya extends StatelessWidget {
  final String intensitas;
  final String statusCahaya;
  final String statusLampu;

  const KartuCahaya({
    super.key,
    required this.intensitas,
    required this.statusCahaya,
    required this.statusLampu,
  });

  static const Color navy = Color(0xFF00007A);

  Color _warnaStatusCahaya() {
    switch (statusCahaya.toUpperCase()) {
      case 'TERANG':
        return const Color(0xFF008A50);
      case 'GELAP':
        return const Color(0xFFB7791F);
      default:
        return Colors.grey;
    }
  }

  Color _warnaStatusLampu() {
    switch (statusLampu.toUpperCase()) {
      case 'MENYALA':
      case 'ON':
        return const Color(0xFF008A50);
      case 'MATI':
      case 'OFF':
        return const Color(0xFFB7791F);
      default:
        return Colors.grey;
    }
  }

  Widget _barisInformasi({
    required IconData ikon,
    required String judul,
    required String nilai,
    required Color warna,
    String? satuan,
  }) {
    return Row(
      children: [
        Icon(ikon, color: warna, size: 21),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            judul,
            style: const TextStyle(
              fontSize: 13,
              color: Colors.black54,
              fontWeight: FontWeight.w500,
            ),
          ),
        ),
        Text(
          nilai,
          style: TextStyle(
            fontSize: 14,
            color: warna,
            fontWeight: FontWeight.w700,
          ),
        ),
        if (satuan != null) ...[
          const SizedBox(width: 4),
          Text(
            satuan,
            style: const TextStyle(
              fontSize: 12,
              color: Colors.black54,
            ),
          ),
        ],
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(17),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: navy.withValues(alpha: 0.05),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: const Color(0xFFFFC107).withValues(alpha: 0.13),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.light_mode_rounded,
                  color: Color(0xFFDAA520),
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Text(
                  'Pemantauan Cahaya',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: navy,
                  ),
                ),
              ),
              const Icon(
                Icons.sensors_rounded,
                color: Color(0xFF008A50),
                size: 19,
              ),
            ],
          ),
          const SizedBox(height: 18),
          _barisInformasi(
            ikon: Icons.wb_sunny_outlined,
            judul: 'Intensitas Cahaya',
            nilai: intensitas,
            satuan: 'Lux',
            warna: const Color(0xFFDAA520),
          ),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 12),
            child: Divider(height: 1),
          ),
          _barisInformasi(
            ikon: Icons.wb_twilight_rounded,
            judul: 'Kondisi Cahaya',
            nilai: statusCahaya,
            warna: _warnaStatusCahaya(),
          ),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 12),
            child: Divider(height: 1),
          ),
          _barisInformasi(
            ikon: Icons.lightbulb_rounded,
            judul: 'Status Lampu LED',
            nilai: statusLampu,
            warna: _warnaStatusLampu(),
          ),
        ],
      ),
    );
  }
}
