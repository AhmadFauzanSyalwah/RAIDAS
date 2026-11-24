
import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';
import 'package:raidas_mobile/models/level.dart';
import 'package:raidas_mobile/models/notif_item.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/level_badge.dart';
import 'package:raidas_mobile/widgets/raidas_app_bar.dart';

class NotifListPage extends StatefulWidget {
  const NotifListPage({super.key});

  @override
  State<NotifListPage> createState() => _NotifListPageState();
}

class _NotifListPageState extends State<NotifListPage> {
  Level? _filter;

  // ==========================================
  // MEMBACA DATA FIREBASE
  // ==========================================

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

      // Ketinggian air
      if (tinggiMap is Map) {
        tinggi = double.tryParse(
              tinggiMap['ketinggian_air_cm']?.toString() ?? '',
            ) ??
            -1;

        statusAir =
            (tinggiMap['status_air'] ?? 'TIDAK_VALID').toString();

        statusSensorAir =
            (tinggiMap['status_sensor'] ?? 'TIDAK_VALID')
                .toString();
      }

      // Kekeruhan air
      if (keruhMap is Map) {
        keruh = double.tryParse(
              keruhMap['nilai_adc']?.toString() ?? '',
            ) ??
            -1;

        statusSensorKeruh =
            (keruhMap['status_sensor'] ?? 'TIDAK_VALID')
                .toString();
      }

      // Pencahayaan
      if (cahayaMap is Map) {
        cahaya = double.tryParse(
              cahayaMap['intensitas_cahaya']?.toString() ?? '',
            ) ??
            -1;
      }
    }

    // Format data
    if (tinggi >= 0) {
      tinggiStr = '${tinggi.toStringAsFixed(1)} cm';
    }

    if (keruh >= 0) {
      keruhStr = 'ADC ${keruh.toStringAsFixed(0)}';
    }

    if (cahaya >= 0) {
      cahayaStr = '${cahaya.toStringAsFixed(1)} Lux';
    }

    // Validasi sensor
    final bool airValid =
        statusSensorAir.toUpperCase() == 'NORMAL' ||
        statusSensorAir.toUpperCase() == 'VALID';

    final bool keruhValid =
        statusSensorKeruh.toUpperCase() == 'NORMAL' ||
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

    final now = TimeOfDay.now();

    final timeStr =
        '${now.hour.toString().padLeft(2, '0')}.'
        '${now.minute.toString().padLeft(2, '0')}';

    return NotifItem(
      level: level,
      headline: headline,
      desc: desc,
      time: timeStr,
      tinggi: tinggiStr,
      keruh: keruhStr,
      sampah: 'Tidak diketahui',
      cahaya: cahayaStr,
      waktuAmbil: '$timeStr.00',
    );
  }

  // ==========================================
  // RINCIAN NOTIFIKASI
  // ==========================================

  void _showDetail(BuildContext context, NotifItem item) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return Container(
          padding: const EdgeInsets.all(20),
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(
              top: Radius.circular(24),
            ),
          ),
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Center(
                  child: Container(
                    width: 45,
                    height: 5,
                    decoration: BoxDecoration(
                      color: Colors.grey.shade300,
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),

                const SizedBox(height: 20),

                Text(
                  'Rincian Notifikasi',
                  style: mont(22, c: C.navy),
                ),

                const SizedBox(height: 16),

                LevelBadge(item.level),

                const SizedBox(height: 12),

                Text(
                  item.title,
                  style: inter(
                    17,
                    w: FontWeight.w700,
                    c: C.navy,
                  ),
                ),

                const SizedBox(height: 6),

                Text(
                  item.desc,
                  style: inter(14, c: C.mu),
                ),

                const SizedBox(height: 18),

                const Divider(),

                _detailRow('Waktu', item.time),
                _detailRow('Ketinggian Air', item.tinggi),
                _detailRow('Kekeruhan Air', item.keruh),
                _detailRow('Pencahayaan', item.cahaya),
                _detailRow('Data Sampah', item.sampah),

                const SizedBox(height: 20),

                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: () => Navigator.pop(context),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: C.navy,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(
                        vertical: 14,
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    child: const Text('Tutup'),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  // Baris informasi rincian
  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Text(
              label,
              style: inter(14, c: C.mu),
            ),
          ),
          Text(
            value,
            style: inter(
              14,
              w: FontWeight.w600,
              c: C.navy,
            ),
          ),
        ],
      ),
    );
  }

  // ==========================================
  // HALAMAN NOTIFIKASI
  // ==========================================

  @override
  Widget build(BuildContext context) {
    final ref = FirebaseDatabase.instance.ref('RAIDAS');

    return Scaffold(
      appBar: raidasAppBar('Notifikasi'),
      body: StreamBuilder<DatabaseEvent>(
        stream: ref.onValue,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(
              child: CircularProgressIndicator(),
            );
          }

          if (snapshot.hasError) {
            return Center(
              child: Text('Error: ${snapshot.error}'),
            );
          }

          if (!snapshot.hasData ||
              snapshot.data!.snapshot.value == null) {
            return Center(
              child: Text(
                'Menunggu data dari alat sensor...',
                style: inter(14, c: C.mu),
              ),
            );
          }

          final rawData = snapshot.data!.snapshot.value;

          if (rawData is! Map) {
            return Center(
              child: Text(
                'Format data Firebase tidak sesuai.',
                style: inter(14, c: C.mu),
              ),
            );
          }

          final data = Map<dynamic, dynamic>.from(rawData);

          final currentNotif = _generateNotifFromData(data);

          final List<NotifItem> items = [currentNotif];

          final terbaru = currentNotif;

          final shown = items
              .where(
                (n) => _filter == null || n.level == _filter,
              )
              .toList();

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _StatusCard(item: terbaru),

              const SizedBox(height: 14),

              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _chip('Semua', null),
                    for (final l in Level.values)
                      _chip(l.label, l),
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
                  padding: const EdgeInsets.symmetric(
                    vertical: 32,
                  ),
                  child: Center(
                    child: Text(
                      'Belum ada notifikasi.',
                      style: inter(14, c: C.mu),
                    ),
                  ),
                ),

              for (final n in shown)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: _NotifTile(
                    item: n,
                    onTap: () {
                      _showDetail(context, n);
                    },
                  ),
                ),

              const SizedBox(height: 12),

              OutlinedButton.icon(
                onPressed: () {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(
                      content: Text(
                        'Membuka dashboard website...',
                      ),
                    ),
                  );
                },
                icon: const Icon(
                  Icons.open_in_new,
                  size: 18,
                ),
                label: Text(
                  'Buka Dashboard Website',
                  style: inter(
                    14,
                    w: FontWeight.w600,
                    c: C.navy,
                  ),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: C.navy,
                  side: const BorderSide(
                    color: C.navy,
                    width: 1.5,
                  ),
                  padding: const EdgeInsets.symmetric(
                    vertical: 14,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  // ==========================================
  // FILTER NOTIFIKASI
  // ==========================================

  Widget _chip(String label, Level? level) {
    final on = _filter == level;

    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(
          label,
          style: inter(
            14,
            w: FontWeight.w600,
            c: on ? Colors.white : C.navy,
          ),
        ),
        selected: on,
        onSelected: (_) {
          setState(() => _filter = level);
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

// ==========================================
// WIDGET STATUS CARD
// ==========================================

class _StatusCard extends StatelessWidget {
  const _StatusCard({required this.item});

  final NotifItem? item;

  @override
  Widget build(BuildContext context) {
    final level = item?.level ?? Level.aman;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: C.navy,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Status saluran saat ini',
                  style: inter(
                    12,
                    c: Colors.white.withAlpha(217),
                  ),
                ),

                Text(
                  level.label,
                  style: mont(28, c: Colors.white),
                ),

                Text(
                  'Diperbarui hari ini, ${item?.time ?? '-'}',
                  style: inter(
                    12,
                    c: Colors.white.withAlpha(217),
                  ),
                ),
              ],
            ),
          ),

          Icon(
            level == Level.aman
                ? Icons.check
                : Icons.warning_amber_rounded,
            color: Colors.white,
            size: 40,
          ),
        ],
      ),
    );
  }
}

// ==========================================
// WIDGET NOTIFIKASI
// ==========================================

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
                  padding: EdgeInsets.only(
                    left: 8,
                    top: 2,
                  ),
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
