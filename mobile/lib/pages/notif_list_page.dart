
import 'package:flutter/material.dart';
import 'package:firebase_database/firebase_database.dart';
import 'package:raidas_mobile/models/level.dart';
import 'package:raidas_mobile/models/notif_item.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/level_badge.dart';
import 'package:raidas_mobile/widgets/raidas_app_bar.dart';
import 'package:raidas_mobile/pages/detail_page.dart';
import 'package:raidas_mobile/services/dashboard_service.dart';

class NotifListPage extends StatefulWidget {
  const NotifListPage({super.key});

  @override
  State<NotifListPage> createState() => _NotifListPageState();
}

class _NotifListPageState extends State<NotifListPage> {
  Level? _filter;

  late Future<Map<String, dynamic>> _dashboardFuture;

  @override
  void initState() {
    super.initState();
    _dashboardFuture = DashboardService().getDashboard();
  }

  // ==========================================
  // MEMBACA DATA FIREBASE TERKINI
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

  // ==========================================
  // KONVERSI DATA PERINGATAN API WEBSITE
  // ==========================================

  NotifItem _itemFromApi(Map<String, dynamic> row) {
    final status = (row['status'] ?? 'Netral').toString();
    final normalized = status.toLowerCase();

    final Level level;

    if (normalized == 'aman') {
      level = Level.aman;
    } else if (normalized.contains('bahaya') || normalized.contains('kritis')) {
      level = Level.bahaya;
    } else {
      level = Level.netral;
    }

    DateTime waktu = DateTime.now();

    final at = row['at']?.toString();
    final parsedAt = at == null ? null : DateTime.tryParse(at);

    final detik = num.tryParse(row['detik']?.toString() ?? '');

    if (parsedAt != null) {
      waktu = parsedAt.toLocal();
    } else if (detik != null) {
      final millis =
          detik > 100000000000 ? detik.toInt() : (detik * 1000).round();

      waktu = DateTime.fromMillisecondsSinceEpoch(millis);
    }

    String nilai(dynamic value) {
      if (value == null) return '--';
      return value.toString();
    }

    final keterangan = (row['keterangan'] ?? '').toString().trim();

    final tinggi = row['air'];
    final keruh = row['keruh'];
    final adc = row['nilai_adc'];
    final lux = row['lux'];

    return NotifItem(
      level: level,
      headline: status,
      desc: keterangan.isNotEmpty ? keterangan : 'Peringatan kondisi saluran.',
      waktu: waktu,
      tinggi: tinggi == null ? '--' : '${nilai(tinggi)} cm',
      keruh: keruh != null
          ? nilai(keruh)
          : adc == null
              ? '--'
              : 'ADC ${nilai(adc)}',
      sampah: nilai(row['level_sampah']),
      cahaya: lux == null ? '--' : '${nilai(lux)} Lux',
    );
  }

  // ==========================================
  // HALAMAN NOTIFIKASI
  // ==========================================

  @override
  Widget build(BuildContext context) {
    final ref = FirebaseDatabase.instance.ref('RAIDAS');
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
      appBar: raidasAppBar('Notifikasi'),
      backgroundColor: colors.surfaceContainerLowest,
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
              child: Text(
                'Error: ${snapshot.error}',
                style: inter(
                  14,
                  w: FontWeight.w600,
                  c: colors.error,
                ),
              ),
            );
          }

          if (!snapshot.hasData || snapshot.data!.snapshot.value == null) {
            return Center(
              child: Text(
                'Menunggu data dari alat sensor...',
                style: inter(
                  14,
                  w: FontWeight.w600,
                  c: colors.onSurfaceVariant,
                ),
              ),
            );
          }

          final rawData = snapshot.data!.snapshot.value;

          if (rawData is! Map) {
            return Center(
              child: Text(
                'Format data Firebase tidak sesuai.',
                style: inter(
                  14,
                  w: FontWeight.w600,
                  c: colors.onSurfaceVariant,
                ),
              ),
            );
          }

          final data = Map<dynamic, dynamic>.from(rawData);
          final currentNotif = _generateNotifFromData(data);

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _StatusCard(item: currentNotif),

              const SizedBox(height: 14),

              // FILTER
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

              // RIWAYAT DARI API WEBSITE
              FutureBuilder<Map<String, dynamic>>(
                future: _dashboardFuture,
                builder: (context, apiSnapshot) {
                  if (apiSnapshot.connectionState == ConnectionState.waiting) {
                    return const Padding(
                      padding: EdgeInsets.all(24),
                      child: Center(
                        child: CircularProgressIndicator(),
                      ),
                    );
                  }

                  if (apiSnapshot.hasError) {
                    return Column(
                      children: [
                        Text(
                          'Gagal memuat riwayat peringatan.',
                          style: inter(
                            14,
                            w: FontWeight.w600,
                            c: colors.onSurfaceVariant,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          apiSnapshot.error.toString(),
                          style: inter(
                            12,
                            w: FontWeight.w600,
                            c: colors.onSurfaceVariant,
                          ),
                          textAlign: TextAlign.center,
                        ),
                        TextButton(
                          onPressed: () {
                            setState(() {
                              _dashboardFuture =
                                  DashboardService().getDashboard();
                            });
                          },
                          child: const Text('Coba lagi'),
                        ),
                      ],
                    );
                  }

                  final rawHistory = apiSnapshot.data?['peringatan'];

                  final List<NotifItem> history = rawHistory is List
                      ? rawHistory
                          .whereType<Map>()
                          .map(
                            (row) => _itemFromApi(
                              Map<String, dynamic>.from(row),
                            ),
                          )
                          .toList()
                      : [];

                  final filtered = history
                      .where(
                        (item) => _filter == null || item.level == _filter,
                      )
                      .toList();

                  return Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Riwayat Peringatan',
                        style: inter(
                          13,
                          w: FontWeight.w600,
                          c: colors.onSurfaceVariant,
                        ),
                      ),
                      const SizedBox(height: 10),
                      if (filtered.isEmpty)
                        Padding(
                          padding: const EdgeInsets.symmetric(
                            vertical: 32,
                          ),
                          child: Center(
                            child: Text(
                              'Belum ada riwayat peringatan.',
                              style: inter(
                                14,
                                w: FontWeight.w600,
                                c: colors.onSurfaceVariant,
                              ),
                            ),
                          ),
                        ),
                      for (final item in filtered)
                        Padding(
                          padding: const EdgeInsets.only(
                            bottom: 12,
                          ),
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
              ),

              const SizedBox(height: 12),

              // TOMBOL DASHBOARD WEBSITE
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
                    c: colors.primary,
                  ),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: colors.primary,
                  side: BorderSide(
                    color: colors.primary,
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
    final colors = Theme.of(context).colorScheme;
    final on = _filter == level;

    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(
          label,
          style: inter(
            14,
            w: FontWeight.w600,
            c: on ? colors.onPrimary : colors.onSurface,
          ),
        ),
        selected: on,
        onSelected: (_) {
          setState(() => _filter = level);
        },
        showCheckmark: false,
        selectedColor: colors.primary,
        backgroundColor: colors.surfaceContainerHighest,
        side: BorderSide(
          color: colors.outlineVariant,
        ),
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
    final colors = Theme.of(context).colorScheme;
    final level = item?.level ?? Level.aman;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: colors.primary,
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
                    w: FontWeight.w600,
                    c: colors.onPrimary.withValues(alpha: 0.85),
                  ),
                ),
                Text(
                  level.label,
                  style: mont(
                    28,
                    c: colors.onPrimary,
                  ),
                ),
                Text(
                  'Diperbarui ${item?.tanggal ?? '-'}, '
                  '${item?.time ?? '-'}',
                  style: inter(
                    12,
                    w: FontWeight.w600,
                    c: colors.onPrimary.withValues(alpha: 0.85),
                  ),
                ),
              ],
            ),
          ),
          Icon(
            level == Level.aman ? Icons.check : Icons.warning_amber_rounded,
            color: colors.onPrimary,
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
    final colors = Theme.of(context).colorScheme;

    return Material(
      color: colors.surfaceContainer,
      elevation: 1.5,
      shadowColor: colors.shadow.withValues(alpha: 0.15),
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
                        c: colors.onSurface,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      item.desc,
                      style: inter(
                        13,
                        w: FontWeight.w600,
                        c: colors.onSurfaceVariant,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        LevelBadge(item.level),
                        const SizedBox(width: 8),
                        Text(
                          item.time,
                          style: inter(
                            13,
                            w: FontWeight.w600,
                            c: colors.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              if (!item.read)
                Padding(
                  padding: const EdgeInsets.only(
                    left: 8,
                    top: 2,
                  ),
                  child: CircleAvatar(
                    radius: 4,
                    backgroundColor: colors.primary,
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
