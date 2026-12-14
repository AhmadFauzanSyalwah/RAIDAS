import 'package:flutter/material.dart';

import 'baris_rincian.dart';
import 'kartu_sensor.dart';

class KartuPemantauanSensor extends StatelessWidget {
  final String ketinggianAir;
  final String statusSensorAir;
  final String kategoriAir;
  final String nilaiKekeruhan;
  final String nilaiNtu;
  final String statusKalibrasi;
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
    required this.nilaiNtu,
    required this.statusKalibrasi,
    required this.teganganAdc,
    required this.statusSensorKekeruhan,
    this.onTapKetinggianAir,
    this.onTapKekeruhanAir,
  });

  @override
  Widget build(BuildContext context) {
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
              judul: 'Sensor kekeruhan',
              nilai: nilaiKekeruhan,
              satuan: ' ADC',
              rincian: [
                BarisRincian(
                  label: 'Nilai NTU',
                  nilai: nilaiNtu == '--' ? '--' : '$nilaiNtu NTU',
                ),
                BarisRincian(
                  label: 'Status kalibrasi',
                  nilai: statusKalibrasi,
                ),
                BarisRincian(
                  label: 'Tegangan ADC',
                  nilai: '$teganganAdc V',
                ),
                BarisRincian(
                  label: 'Status sensor',
                  nilai: statusSensorKekeruhan,
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}
