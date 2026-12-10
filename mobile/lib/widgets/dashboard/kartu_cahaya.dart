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
        return const Color(0xFF8292A8);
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
        return const Color(0xFF8292A8);
    }
  }

  Widget _barisInformasi({
    required BuildContext context,
    required IconData ikon,
    required String judul,
    required String nilai,
    required Color warna,
    String? satuan,
    bool nilaiUtama = false,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Row(
      children: [
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: warna.withValues(alpha: 0.09),
            borderRadius: BorderRadius.circular(11),
          ),
          child: Icon(
            ikon,
            color: warna,
            size: 19,
          ),
        ),
        const SizedBox(width: 11),
        Expanded(
          child: Text(
            judul,
            style: TextStyle(
              fontSize: 12,
              color: colors.onSurfaceVariant,
              fontWeight: FontWeight.w500,
            ),
          ),
        ),
        Flexible(
          child: Text(
            nilai,
            textAlign: TextAlign.end,
            style: TextStyle(
              fontSize: nilaiUtama ? 17 : 13,
              color: nilaiUtama ? colors.onSurface : warna,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        if (satuan != null) ...[
          const SizedBox(width: 5),
          Text(
            satuan,
            style: TextStyle(
              fontSize: 11,
              color: colors.onSurfaceVariant,
              fontWeight: FontWeight.w500,
            ),
          ),
        ],
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    const warnaCahaya = Color(0xFFE6A23C);
    const warnaBiru = Color(0xFF2962DF);

    return Card(
      margin: EdgeInsets.zero,
      elevation: isDark ? 1 : 0,
      shadowColor: Colors.black.withValues(alpha: 0.10),
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(
          color: colors.outlineVariant.withValues(
            alpha: isDark ? 0.65 : 0.8,
          ),
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: warnaCahaya.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: const Icon(
                    Icons.light_mode_rounded,
                    color: warnaCahaya,
                    size: 23,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Pemantauan Cahaya',
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: colors.onSurface,
                    ),
                  ),
                ),
                const Icon(
                  Icons.sensors_rounded,
                  color: warnaBiru,
                  size: 20,
                ),
              ],
            ),
            const SizedBox(height: 22),
            _barisInformasi(
              context: context,
              ikon: Icons.wb_sunny_outlined,
              judul: 'Intensitas Cahaya',
              nilai: intensitas,
              satuan: 'Lux',
              warna: warnaCahaya,
              nilaiUtama: true,
            ),
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 14),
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
              padding: const EdgeInsets.symmetric(vertical: 14),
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
      ),
    );
  }
}
