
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

  Color _warnaStatusCahaya() {
    switch (statusCahaya.toUpperCase()) {
      case 'TERANG':
        return const Color(0xFF20A477);
      case 'GELAP':
        return const Color(0xFFE6A23C);
      default:
        return Colors.grey;
    }
  }

  Color _warnaStatusLampu() {
    switch (statusLampu.toUpperCase()) {
      case 'MENYALA':
      case 'ON':
        return const Color(0xFF20A477);
      case 'MATI':
      case 'OFF':
        return const Color(0xFFE6A23C);
      default:
        return Colors.grey;
    }
  }

  Widget _barisInformasi({
    required BuildContext context,
    required IconData ikon,
    required String judul,
    required String nilai,
    required Color warna,
    String? satuan,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Row(
      children: [
        Icon(ikon, color: warna, size: 21),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            judul,
            style: TextStyle(
              fontSize: 13,
              color: colors.onSurfaceVariant,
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
            style: TextStyle(
              fontSize: 12,
              color: colors.onSurfaceVariant,
            ),
          ),
        ],
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(17),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: colors.outlineVariant,
        ),
        boxShadow: [
          BoxShadow(
            color: colors.primary.withValues(alpha: 0.05),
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
                  color: const Color(0xFFE6A23C).withValues(alpha: 0.13),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.light_mode_rounded,
                  color: Color(0xFFE6A23C),
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  'Pemantauan Cahaya',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: colors.onSurface,
                  ),
                ),
              ),
              const Icon(
                Icons.sensors_rounded,
                color: Color(0xFF20A477),
                size: 19,
              ),
            ],
          ),
          const SizedBox(height: 18),
          _barisInformasi(
            context: context,
            ikon: Icons.wb_sunny_outlined,
            judul: 'Intensitas Cahaya',
            nilai: intensitas,
            satuan: 'Lux',
            warna: const Color(0xFFE6A23C),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Divider(
              height: 1,
              color: colors.outlineVariant,
            ),
          ),
          _barisInformasi(
            context: context,
            ikon: Icons.wb_twilight_rounded,
            judul: 'Kondisi Cahaya',
            nilai: statusCahaya,
            warna: _warnaStatusCahaya(),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Divider(
              height: 1,
              color: colors.outlineVariant,
            ),
          ),
          _barisInformasi(
            context: context,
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
