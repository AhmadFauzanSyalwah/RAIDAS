import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';
import 'package:raidas_mobile/models/level.dart';
import 'package:raidas_mobile/models/notif_item.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/level_badge.dart';
import 'package:raidas_mobile/pages/detail_page.dart';

class BagianNotifikasiDashboard extends StatefulWidget {
  const BagianNotifikasiDashboard({super.key});

  @override
  State<BagianNotifikasiDashboard> createState() =>
      _BagianNotifikasiDashboardState();
}

class _BagianNotifikasiDashboardState extends State<BagianNotifikasiDashboard> {
  Level? _filter;

  NotifItem _generateNotifFromData(dynamic data) {
    String tinggiStr = '--';
    String keruhStr = '--';
    String cahayaStr = '--';

    double tinggi = -1;
    double keruh = -1;
    double cahaya = -1;

    String statusAir = 'TIDAK_VALID';
    String statusSensorAir = 'TIDAK_VALID';
    String statusSensorKeruh = 'TIDAK_VALID';

    if (data is Map) {
      final tinggiMap = data['ketinggian_air'];
      final keruhMap = data['kekeruhan_air'];
      final cahayaMap = data['pencahayaan'];

      if (tinggiMap is Map) {
        tinggi = double.tryParse(
              tinggiMap['ketinggian_air_cm']?.toString() ?? '',
            ) ??
            -1;

        statusAir = (tinggiMap['status_air'] ?? 'TIDAK_VALID').toString();
        statusSensorAir =
            (tinggiMap['status_sensor'] ?? 'TIDAK_VALID').toString();
      }

      if (keruhMap is Map) {
        keruh = double.tryParse(
              keruhMap['nilai_adc']?.toString() ?? '',
            ) ??
            -1;

        statusSensorKeruh =
            (keruhMap['status_sensor'] ?? 'TIDAK_VALID').toString();
      }

      if (cahayaMap is Map) {
        cahaya = double.tryParse(
              cahayaMap['intensitas_cahaya']?.toString() ?? '',
            ) ??
            -1;
      }
    }

    if (tinggi >= 0) {
      tinggiStr = '${tinggi.toStringAsFixed(1)} cm';
    }

    if (keruh >= 0) {
      keruhStr = 'ADC ${keruh.toStringAsFixed(0)}';
    }

    if (cahaya >= 0) {
      cahayaStr = '${cahaya.toStringAsFixed(1)} Lux';
    }

    final bool airValid = statusSensorAir.toUpperCase() == 'NORMAL' ||
        statusSensorAir.toUpperCase() == 'VALID';

    final bool keruhValid = statusSensorKeruh.toUpperCase() == 'NORMAL' ||
        statusSensorKeruh.toUpperCase() == 'VALID';

    Level level;
    String headline;
    String desc;

    if (!airValid || tinggi < 0 || !keruhValid || keruh < 0) {
      level = Level.netral;
      headline = 'Data sensor tidak valid';
      desc = 'Periksa koneksi atau kondisi sensor.';
    } else {
      switch (statusAir.toUpperCase()) {
        case 'RENDAH':
          level = Level.aman;
          headline = 'Kondisi saluran aman';
          desc = 'Ketinggian air rendah. Tinggi $tinggiStr.';
          break;

        case 'SEDANG':
          level = Level.netral;
          headline = 'Waspada, ketinggian air meningkat';
          desc = 'Ketinggian air sedang. Tinggi $tinggiStr.';
          break;

        case 'TINGGI':
          level = Level.bahaya;
          headline = 'Bahaya! Ketinggian air tinggi';
          desc = 'Segera periksa saluran. Tinggi air $tinggiStr.';
          break;

        default:
          level = Level.netral;
          headline = 'Data sensor tidak valid';
          desc = 'Status ketinggian air tidak dikenali.';
      }
    }

    return NotifItem(
      level: level,
      headline: headline,
      desc: desc,
      waktu: DateTime.now(),
      tinggi: tinggiStr,
      keruh: keruhStr,
      sampah: 'Tidak diketahui',
      cahaya: cahayaStr,
    );
  }

  @override
  Widget build(BuildContext context) {
    final ref = FirebaseDatabase.instance.ref('RAIDAS');

    return StreamBuilder<DatabaseEvent>(
      stream: ref.onValue,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const SizedBox(
            height: 100,
            child: Center(
              child: CircularProgressIndicator(),
            ),
          );
        }

        if (snapshot.hasError) {
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Text('Gagal mengambil notifikasi: ${snapshot.error}'),
          );
        }

        if (!snapshot.hasData || snapshot.data!.snapshot.value == null) {
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Text(
              'Menunggu data dari alat sensor...',
              style: inter(14, c: C.mu),
            ),
          );
        }

        final rawData = snapshot.data!.snapshot.value;

        if (rawData is! Map) {
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Text(
              'Format data Firebase tidak sesuai.',
              style: inter(14, c: C.mu),
            ),
          );
        }

        final data = Map<dynamic, dynamic>.from(rawData);
        final currentNotif = _generateNotifFromData(data);

        final items = [currentNotif];

        final shown = items
            .where(
              (item) => _filter == null || item.level == _filter,
            )
            .toList();

        return Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _chip('Semua', null),
                  for (final level in Level.values) _chip(level.label, level),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Text(
              'Hari ini',
              style: inter(
                13,
                w: FontWeight.w600,
                c: C.mu,
              ),
            ),
            const SizedBox(height: 10),
            if (shown.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 32),
                child: Center(
                  child: Text(
                    'Belum ada notifikasi.',
                    style: inter(14, c: C.mu),
                  ),
                ),
              ),
            for (final item in shown)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _NotifTile(
                  item: item,
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => DetailPage(item: item),
                      ),
                    );
                  },
                ),
              ),
          ],
        );
      },
    );
  }

  Widget _chip(String label, Level? level) {
    final selected = _filter == level;

    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(
          label,
          style: inter(
            14,
            w: FontWeight.w600,
            c: selected ? Colors.white : C.navy,
          ),
        ),
        selected: selected,
        onSelected: (_) {
          setState(() {
            _filter = level;
          });
        },
        showCheckmark: false,
        selectedColor: C.navy,
        backgroundColor: Colors.white,
        side: const BorderSide(color: C.bd),
        shape: const StadiumBorder(),
      ),
    );
  }
}

class _NotifTile extends StatelessWidget {
  const _NotifTile({
    required this.item,
    required this.onTap,
  });

  final NotifItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      elevation: 1.5,
      shadowColor: const Color(0x2600003C),
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: CircleAvatar(
                  radius: 6,
                  backgroundColor: item.level.dot,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      item.title,
                      style: inter(
                        14,
                        w: FontWeight.w700,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      item.desc,
                      style: inter(13, c: C.mu),
                    ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        LevelBadge(item.level),
                        const SizedBox(width: 8),
                        Text(
                          item.time,
                          style: inter(13, c: C.mu),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              if (!item.read)
                const Padding(
                  padding: EdgeInsets.only(left: 8, top: 2),
                  child: CircleAvatar(
                    radius: 4,
                    backgroundColor: C.blue,
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
