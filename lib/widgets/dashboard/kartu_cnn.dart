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
    final warnaStatus =
        dataBaru ? const Color(0xFF20A477) : const Color(0xFFE6A23C);

    final ikonStatus =
        dataBaru ? Icons.fiber_new_rounded : Icons.history_rounded;

    return KartuSensor(
      ikon: Icons.delete_outline_rounded,
      judul: 'Penumpukan sampah',
      nilai: sampah,
      satuan: '',
      rincian: [
        AnimatedContainer(
          duration: const Duration(milliseconds: 350),
          curve: Curves.easeInOut,
          padding: const EdgeInsets.symmetric(
            horizontal: 11,
            vertical: 9,
          ),
          decoration: BoxDecoration(
            color: warnaStatus.withValues(alpha: 0.09),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Row(
            children: [
              Icon(
                ikonStatus,
                size: 18,
                color: warnaStatus,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  dataBaru
                      ? 'Hasil CNN baru terdeteksi'
                      : 'Menggunakan hasil CNN terakhir',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: warnaStatus,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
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
