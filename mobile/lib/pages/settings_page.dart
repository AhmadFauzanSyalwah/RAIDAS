
import 'package:flutter/material.dart';
import 'package:raidas_mobile/models/notif_settings.dart';
import 'package:raidas_mobile/pages/login_page.dart';
import 'package:raidas_mobile/theme/app_theme.dart';
import 'package:raidas_mobile/widgets/raidas_app_bar.dart';
import 'package:raidas_mobile/widgets/profile/interval_pemantauan_card.dart';

class SettingsPage extends StatelessWidget {
  const SettingsPage({
    super.key,
    required this.settings,
    required this.onChanged,
  });

  final NotifSettings settings;
  final VoidCallback onChanged;

  static const Color _biru = Color(0xFF2962DF);
  static const Color _latar = Color(0xFFEEF0FA);
  static const Color _biruMuda = Color(0xFFEEF3FF);
  static const Color _borderBiru = Color(0xFFD7E4FF);

  Widget _tile(
    BuildContext context,
    String title,
    String sub,
    bool value,
    ValueChanged<bool> set,
  ) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;

    return SwitchListTile(
      value: value,
      onChanged: (v) {
        set(v);
        onChanged();
      },
      title: Text(
        title,
        style: inter(
          15,
          w: FontWeight.w700,
          c: colors.onSurface,
        ),
      ),
      subtitle: Text(
        sub,
        style: inter(
          13,
          w: FontWeight.w600,
          c: colors.onSurfaceVariant,
        ),
      ),
      thumbColor: const WidgetStatePropertyAll(Colors.white),
      activeTrackColor: _biru,
      inactiveTrackColor: colors.surfaceContainerHighest,
      contentPadding: const EdgeInsets.symmetric(
        horizontal: 18,
        vertical: 5,
      ),
    );
  }

  Widget _group(BuildContext context, List<Widget> tiles) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? colors.surfaceContainer : Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: isDark
              ? colors.outlineVariant.withValues(alpha: 0.35)
              : _borderBiru,
          width: 1,
        ),
        boxShadow: isDark
            ? []
            : [
                BoxShadow(
                  color: _biru.withValues(alpha: 0.055),
                  blurRadius: 16,
                  offset: const Offset(0, 5),
                ),
              ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(17),
        child: Column(
          children: [
            for (var i = 0; i < tiles.length; i++) ...[
              if (i > 0)
                Divider(
                  height: 1,
                  indent: 18,
                  endIndent: 18,
                  color: isDark
                      ? colors.outlineVariant.withValues(alpha: 0.35)
                      : _borderBiru.withValues(alpha: 0.75),
                ),
              tiles[i],
            ],
          ],
        ),
      ),
    );
  }

  Widget _sectionTitle(
    BuildContext context,
    String title,
    IconData icon,
  ) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Row(
      children: [
        Container(
          width: 38,
          height: 38,
          decoration: BoxDecoration(
            color: isDark ? colors.primary.withValues(alpha: 0.15) : _biruMuda,
            borderRadius: BorderRadius.circular(11),
            border: Border.all(
              color:
                  isDark ? colors.primary.withValues(alpha: 0.2) : _borderBiru,
            ),
          ),
          child: Icon(
            icon,
            color: isDark ? colors.primary : _biru,
            size: 20,
          ),
        ),
        const SizedBox(width: 12),
        Text(
          title,
          style: inter(
            16,
            w: FontWeight.w800,
            c: colors.onSurface,
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = settings;
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    return Scaffold(
      appBar: raidasAppBar('Pengaturan'),
      backgroundColor: isDark ? colors.surface : _latar,
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _sectionTitle(
            context,
            'Pemantauan Sistem',
            Icons.monitor_heart_rounded,
          ),
          const SizedBox(height: 12),
          const IntervalPemantauanCard(),
          const SizedBox(height: 26),
          _sectionTitle(
            context,
            'Notifikasi',
            Icons.notifications_active_rounded,
          ),
          const SizedBox(height: 12),
          _group(context, [
            _tile(
              context,
              'Terima notifikasi',
              'Aktifkan push notifikasi di perangkat ini',
              s.terima,
              (v) => s.terima = v,
            ),
            _tile(
              context,
              'Peringatan Bahaya',
              'Ketinggian air tinggi, sampah banyak',
              s.bahaya,
              (v) => s.bahaya = v,
            ),
            _tile(
              context,
              'Peringatan Netral',
              'Penumpukan sampah sedang',
              s.netral,
              (v) => s.netral = v,
            ),
            _tile(
              context,
              'Kembali Aman',
              'Beri tahu saat kondisi normal lagi',
              s.kembaliAman,
              (v) => s.kembaliAman = v,
            ),
          ]),
          const SizedBox(height: 16),
          _group(context, [
            _tile(
              context,
              'Suara',
              'Bunyi saat notifikasi masuk',
              s.suara,
              (v) => s.suara = v,
            ),
            _tile(
              context,
              'Getar',
              'Getarkan perangkat',
              s.getar,
              (v) => s.getar = v,
            ),
          ]),
          const SizedBox(height: 30),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: () {
                Navigator.of(context).pushAndRemoveUntil(
                  MaterialPageRoute(
                    builder: (_) => const LoginPage(),
                  ),
                  (_) => false,
                );
              },
              icon: const Icon(
                Icons.logout_rounded,
                size: 19,
              ),
              label: Text(
                'Keluar',
                style: inter(
                  14,
                  w: FontWeight.w700,
                  c: Colors.white,
                ),
              ),
              style: FilledButton.styleFrom(
                backgroundColor: _biru,
                foregroundColor: Colors.white,
                elevation: 0,
                padding: const EdgeInsets.symmetric(
                  vertical: 16,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(14),
                ),
              ),
            ),
          ),
          const SizedBox(height: 20),
        ],
      ),
    );
  }
}
