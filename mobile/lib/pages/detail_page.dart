
import 'package:flutter/material.dart';
import 'package:raidas_mobile/models/level.dart';
import 'package:raidas_mobile/models/notif_item.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/level_badge.dart';
import 'package:raidas_mobile/widgets/raidas_app_bar.dart';

class DetailPage extends StatelessWidget {
  const DetailPage({super.key, required this.item});

  final NotifItem item;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Scaffold(
      appBar: raidasAppBar('Rincian Peringatan', back: true),
      backgroundColor: colors.surfaceContainerLowest,
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: LevelBadge(item.level),
          ),
          const SizedBox(height: 8),
          Text(
            item.headline,
            style: mont(
              18,
              c: colors.onSurface,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            '${item.tanggal} · ${item.time} WITA',
            style: inter(
              13,
              c: colors.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 14),
          _DetectionImage(
            tanggal: item.tanggal,
            time: item.time,
          ),
          const SizedBox(height: 14),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.9,
            children: [
              _Info('Waktu Pengambilan', item.waktuAmbil),
              _Info('Ketinggian Air', item.tinggi),
              _Info('Kekeruhan', item.keruh),
              _Info('Kondisi Sampah', item.sampah),
              _Info('Pencahayaan', item.cahaya),
              _Info(
                'Status Sistem',
                item.level.label,
                badge: item.level,
              ),
            ],
          ),
          const SizedBox(height: 20),
          FilledButton.icon(
            onPressed: () {
              // TODO: integrasi URL website RAIDAS.
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(
                  content: Text('Membuka website RAIDAS...'),
                ),
              );
            },
            icon: const Icon(
              Icons.open_in_new,
              size: 18,
            ),
            label: Text(
              'Buka di Website',
              style: inter(
                14,
                w: FontWeight.w600,
                c: Colors.white,
              ),
            ),
            style: FilledButton.styleFrom(
              backgroundColor: C.green,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
          ),
          const SizedBox(height: 10),
          OutlinedButton(
            onPressed: () => Navigator.of(context).pop(),
            style: OutlinedButton.styleFrom(
              foregroundColor: colors.primary,
              side: BorderSide(
                color: colors.primary,
                width: 1.5,
              ),
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
            child: Text(
              'Tandai Sudah Dibaca',
              style: inter(
                14,
                w: FontWeight.w600,
                c: colors.primary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// ==========================================
// WIDGET INFORMASI
// ==========================================

class _Info extends StatelessWidget {
  const _Info(
    this.label,
    this.value, {
    this.badge,
  });

  final String label;
  final String value;
  final Level? badge;

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: 14,
        vertical: 8,
      ),
      decoration: BoxDecoration(
        color: colors.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: colors.outlineVariant.withValues(alpha: 0.35),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            label,
            style: inter(
              11,
              w: FontWeight.w500,
              c: colors.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 2),
          if (badge != null)
            LevelBadge(badge!)
          else
            Text(
              value,
              style: mont(
                14,
                c: colors.onSurface,
              ),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
        ],
      ),
    );
  }
}

// ==========================================
// GAMBAR DETEKSI
// ==========================================

class _DetectionImage extends StatelessWidget {
  const _DetectionImage({
    required this.tanggal,
    required this.time,
  });

  final String tanggal;
  final String time;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(14),
      child: AspectRatio(
        aspectRatio: 16 / 9,
        child: LayoutBuilder(
          builder: (context, c) {
            final w = c.maxWidth;
            final h = c.maxHeight;

            return Stack(
              children: [
                Positioned.fill(
                  child: Image.asset(
                    'assets/saluran-drainase.png',
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => Container(
                      color: const Color(0xFF262F3D),
                      alignment: Alignment.center,
                      child: Text(
                        'Saluran Drainase',
                        style: mont(
                          16,
                          c: Colors.white,
                        ),
                      ),
                    ),
                  ),
                ),
                Positioned(
                  left: w * 0.375,
                  top: h * 0.632,
                  width: w * 0.234,
                  height: h * 0.279,
                  child: Container(
                    decoration: BoxDecoration(
                      border: Border.all(
                        color: C.detect,
                        width: 2,
                      ),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ),
                Positioned(
                  left: w * 0.375,
                  top: h * 0.632 - 18,
                  child: Container(
                    color: C.detect,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 1,
                    ),
                    child: Text(
                      'botol plastik 0,91',
                      style: inter(
                        11,
                        w: FontWeight.w600,
                        c: const Color(0xFF002211),
                      ),
                    ),
                  ),
                ),
                Positioned(
                  left: 10,
                  bottom: 10,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 3,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.black.withValues(alpha: 0.75),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: Text(
                      '$tanggal, $time WITA',
                      style: inter(
                        12,
                        c: Colors.white,
                      ),
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
