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
    final colors = Theme.of(context).colorScheme;

    return StreamBuilder<DatabaseEvent>(
      stream: ref.onValue,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return Container(
            height: 110,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: colors.surface,
              borderRadius: BorderRadius.circular(16),
            ),
            child: CircularProgressIndicator(
              color: colors.primary,
              strokeWidth: 2.5,
            ),
          );
        }

        if (snapshot.hasError) {
          return _pesanStatus(
            context: context,
            icon: Icons.cloud_off_rounded,
            pesan: 'Gagal mengambil notifikasi: ${snapshot.error}',
            warna: Colors.red,
          );
        }

        if (!snapshot.hasData || snapshot.data!.snapshot.value == null) {
          return _pesanStatus(
            context: context,
            icon: Icons.sensors_off_rounded,
            pesan: 'Menunggu data dari alat sensor...',
          );
        }

        final rawData = snapshot.data!.snapshot.value;

        if (rawData is! Map) {
          return _pesanStatus(
            context: context,
            icon: Icons.warning_amber_rounded,
            pesan: 'Format data Firebase tidak sesuai.',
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
                  _chip(context, 'Semua', null),
                  for (final level in Level.values)
                    _chip(context, level.label, level),
                ],
              ),
            ),
            const SizedBox(height: 18),
            Text(
              'Hari ini',
              style: inter(
                13,
                w: FontWeight.w700,
                c: colors.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 11),
            if (shown.isEmpty)
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(vertical: 30),
                decoration: BoxDecoration(
                  color: colors.surface,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: colors.outlineVariant,
                  ),
                ),
                child: Column(
                  children: [
                    Icon(
                      Icons.notifications_none_rounded,
                      size: 34,
                      color: colors.onSurfaceVariant.withValues(alpha: 0.55),
                    ),
                    const SizedBox(height: 9),
                    Text(
                      'Belum ada notifikasi.',
                      style: inter(
                        13,
                        w: FontWeight.w600,
                        c: colors.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
            for (int i = 0; i < shown.length; i++)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _NotifTile(
                  item: shown[i],
                  onTap: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => DetailPage(item: shown[i]),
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

  Widget _pesanStatus({
    required BuildContext context,
    required IconData icon,
    required String pesan,
    Color? warna,
  }) {
    final colors = Theme.of(context).colorScheme;
    final warnaAktif = warna ?? colors.onSurfaceVariant;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(
        horizontal: 16,
        vertical: 20,
      ),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: colors.outlineVariant,
        ),
      ),
      child: Row(
        children: [
          Icon(icon, color: warnaAktif, size: 23),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              pesan,
              style: inter(
                13,
                w: FontWeight.w600,
                c: warnaAktif,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _chip(BuildContext context, String label, Level? level) {
    final colors = Theme.of(context).colorScheme;
    final selected = _filter == level;

    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(
          label,
          style: inter(
            13,
            w: FontWeight.w600,
            c: selected ? colors.onPrimary : colors.onSurface,
          ),
        ),
        selected: selected,
        onSelected: (_) {
          setState(() {
            _filter = level;
          });
        },
        showCheckmark: false,
        selectedColor: colors.primary,
        backgroundColor: colors.surface,
        side: BorderSide(
          color: selected ? colors.primary : colors.outlineVariant,
        ),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(30),
        ),
        padding: const EdgeInsets.symmetric(
          horizontal: 8,
          vertical: 5,
        ),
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
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0.0, end: 1.0),
      duration: const Duration(milliseconds: 400),
      curve: Curves.easeOutCubic,
      builder: (context, value, child) {
        return Opacity(
          opacity: value,
          child: Transform.translate(
            offset: Offset(0, 12 * (1 - value)),
            child: child,
          ),
        );
      },
      child: Material(
        color: colors.surface,
        elevation: isDark ? 0 : 1,
        shadowColor: Colors.black.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(16),
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: onTap,
          child: Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color: colors.outlineVariant.withValues(alpha: 0.75),
              ),
            ),
            padding: const EdgeInsets.all(15),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 4,
                  height: 62,
                  decoration: BoxDecoration(
                    color: item.level.dot,
                    borderRadius: BorderRadius.circular(5),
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
                          c: colors.onSurface,
                        ),
                      ),
                      const SizedBox(height: 5),
                      Text(
                        item.desc,
                        style: inter(
                          12,
                          w: FontWeight.w600,
                          c: colors.onSurfaceVariant,
                        ),
                      ),
                      const SizedBox(height: 11),
                      Wrap(
                        crossAxisAlignment: WrapCrossAlignment.center,
                        spacing: 9,
                        runSpacing: 6,
                        children: [
                          LevelBadge(item.level),
                          Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.access_time_rounded,
                                size: 13,
                                color: colors.onSurfaceVariant,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                item.time,
                                style: inter(
                                  11,
                                  w: FontWeight.w600,
                                  c: colors.onSurfaceVariant,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 6),
                Column(
                  children: [
                    if (!item.read)
                      Container(
                        width: 8,
                        height: 8,
                        decoration: BoxDecoration(
                          color: colors.primary,
                          shape: BoxShape.circle,
                        ),
                      ),
                    const SizedBox(height: 14),
                    Icon(
                      Icons.chevron_right_rounded,
                      size: 21,
                      color: colors.onSurfaceVariant.withValues(alpha: 0.7),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
