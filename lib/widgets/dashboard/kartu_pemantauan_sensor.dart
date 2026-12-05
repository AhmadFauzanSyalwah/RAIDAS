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

    return Column(
      children: [
        InkWell(
          onTap: onTapKetinggianAir,
          borderRadius: BorderRadius.circular(18),
          child: KartuSensor(
            ikon: Icons.water,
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
        const SizedBox(height: 12),
        InkWell(
          onTap: onTapKekeruhanAir,
          borderRadius: BorderRadius.circular(18),
          child: KartuSensor(
            ikon: Icons.opacity,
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
              Text(
                'Kategori NTU belum tersedia karena sensor belum dikalibrasi.',
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                  fontSize: 12,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
