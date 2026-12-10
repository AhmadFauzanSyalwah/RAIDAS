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
    final colors = Theme.of(context).colorScheme;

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
          width: double.infinity,
          padding: const EdgeInsets.symmetric(
            horizontal: 13,
            vertical: 12,
          ),
          decoration: BoxDecoration(
            color: warnaStatus.withValues(alpha: 0.09),
            borderRadius: BorderRadius.circular(13),
            border: Border.all(
              color: warnaStatus.withValues(alpha: 0.22),
              width: 1,
            ),
          ),
          child: Row(
            children: [
              Container(
                width: 32,
                height: 32,
                decoration: BoxDecoration(
                  color: warnaStatus.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  ikonStatus,
                  size: 19,
                  color: warnaStatus,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      dataBaru ? 'Data terbaru' : 'Data sebelumnya',
                      style: TextStyle(
                        color: warnaStatus,
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      dataBaru
                          ? 'Hasil CNN baru terdeteksi'
                          : 'Menggunakan hasil CNN terakhir',
                      style: TextStyle(
                        color: colors.onSurfaceVariant,
                        fontSize: 11,
                        fontWeight: FontWeight.w500,
                        height: 1.4,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 15),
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
