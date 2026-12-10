import 'package:flutter/material.dart';

import 'baris_rincian.dart';
import 'kartu_sensor.dart';

class KartuPemantauanSensor extends StatelessWidget {
  final String ketinggianAir;
  final String statusSensorAir;
  final String kategoriAir;
  final String nilaiKekeruhan;
  final String teganganAdc;
  final String statusSensorKekeruhan;
  final VoidCallback? onTapKetinggianAir;
  final VoidCallback? onTapKekeruhanAir;

  const KartuPemantauanSensor({
    super.key,
    required this.ketinggianAir,
    required this.statusSensorAir,
    required this.kategoriAir,
    required this.nilaiKekeruhan,
    required this.teganganAdc,
    required this.statusSensorKekeruhan,
    this.onTapKetinggianAir,
    this.onTapKekeruhanAir,
  });

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    const warnaBiru = Color(0xFF2962DF);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Material(
          color: Colors.transparent,
          borderRadius: BorderRadius.circular(18),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onTapKetinggianAir,
            child: KartuSensor(
              ikon: Icons.water_drop_rounded,
              judul: 'Ketinggian air',
              nilai: ketinggianAir,
              satuan: ' cm',
              rincian: [
                BarisRincian(
                  label: 'Status sensor',
                  nilai: statusSensorAir,
                ),
                BarisRincian(
                  label: 'Kategori',
                  nilai: kategoriAir,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 12),
        Material(
          color: Colors.transparent,
          borderRadius: BorderRadius.circular(18),
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onTapKekeruhanAir,
            child: KartuSensor(
              ikon: Icons.water_drop_outlined,
              judul: 'Nilai sensor kekeruhan',
              nilai: nilaiKekeruhan,
              satuan: ' ADC',
              rincian: [
                BarisRincian(
                  label: 'Tegangan ADC',
                  nilai: '$teganganAdc V',
                ),
                BarisRincian(
                  label: 'Status sensor',
                  nilai: statusSensorKekeruhan,
                ),
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.only(top: 5),
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(
                    color: warnaBiru.withValues(alpha: 0.07),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: warnaBiru.withValues(alpha: 0.12),
                    ),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(
                        Icons.info_outline_rounded,
                        color: warnaBiru,
                        size: 17,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Kategori NTU belum tersedia karena sensor belum dikalibrasi.',
                          style: TextStyle(
                            color: colors.onSurfaceVariant,
                            fontSize: 11,
                            height: 1.5,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
