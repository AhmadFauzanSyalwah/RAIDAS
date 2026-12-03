import 'package:flutter/material.dart';
import 'baris_rincian.dart';
import 'kartu_sensor.dart';

class KartuCNN extends StatelessWidget {
  final String sampah;
  final String? confidence;
  final dynamic probabilitasBerisiko;
  final String cahaya;
  final String statusLampu;
  final bool dataBaru;
  final String Function(dynamic) formatPersentase;

  const KartuCNN({
    super.key,
    required this.sampah,
    required this.confidence,
    required this.probabilitasBerisiko,
    required this.cahaya,
    required this.statusLampu,
    required this.dataBaru,
    required this.formatPersentase,
  });

  @override
  Widget build(BuildContext context) {
    return KartuSensor(
      ikon: Icons.delete_outline,
      judul: 'Penumpukan sampah',
      nilai: sampah,
      satuan: '',
      rincian: [
        Row(
          children: [
            Icon(
              dataBaru ? Icons.fiber_new : Icons.check_circle_outline,
              size: 16,
              color: dataBaru ? Colors.green : Colors.orange,
            ),
            const SizedBox(width: 6),
            Text(
              dataBaru
                  ? 'Hasil CNN baru terdeteksi'
                  : 'Menggunakan hasil CNN terakhir',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: dataBaru ? Colors.green : Colors.orange,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        if (confidence != null)
          BarisRincian(
            label: 'Confidence CNN',
            nilai: confidence!,
          ),
        BarisRincian(
          label: 'Probabilitas berisiko',
          nilai: probabilitasBerisiko == null
              ? 'Belum tersedia'
              : formatPersentase(probabilitasBerisiko),
        ),
        BarisRincian(
          label: 'Kondisi cahaya',
          nilai: cahaya,
        ),
        BarisRincian(
          label: 'Status lampu',
          nilai: statusLampu,
        ),
      ],
    );
  }
}
