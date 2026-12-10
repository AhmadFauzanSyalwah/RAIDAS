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

  Widget _tile(String title, String sub, bool value, ValueChanged<bool> set) {
    return SwitchListTile(
      value: value,
      onChanged: (v) {
        set(v);
        onChanged();
      },
      title: Text(title, style: inter(15, w: FontWeight.w700)),
      subtitle: Text(sub, style: inter(13, c: C.mu)),
      thumbColor: const WidgetStatePropertyAll(Colors.white),
      activeTrackColor: C.green,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16),
    );
  }

  Widget _group(List<Widget> tiles) {
    return Card(
      color: Colors.white,
      elevation: 1.5,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          for (var i = 0; i < tiles.length; i++) ...[
            if (i > 0) const Divider(height: 1, color: C.bd),
            tiles[i],
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = settings;

    return Scaffold(
      appBar: raidasAppBar('Pengaturan'),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            'Pemantauan Sistem',
            style: inter(16, w: FontWeight.w800),
          ),
          const SizedBox(height: 10),
          const IntervalPemantauanCard(),
          const SizedBox(height: 22),
          Text(
            'Notifikasi',
            style: inter(16, w: FontWeight.w800),
          ),
          const SizedBox(height: 10),
          _group([
            _tile(
              'Terima notifikasi',
              'Aktifkan push notifikasi di perangkat ini',
              s.terima,
              (v) => s.terima = v,
            ),
            _tile(
              'Peringatan Bahaya',
              'Ketinggian air tinggi, sampah banyak',
              s.bahaya,
              (v) => s.bahaya = v,
            ),
            _tile(
              'Peringatan Netral',
              'Penumpukan sampah sedang',
              s.netral,
              (v) => s.netral = v,
            ),
            _tile(
              'Kembali Aman',
              'Beri tahu saat kondisi normal lagi',
              s.kembaliAman,
              (v) => s.kembaliAman = v,
            ),
          ]),
          const SizedBox(height: 14),
          _group([
            _tile(
              'Suara',
              'Bunyi saat notifikasi masuk',
              s.suara,
              (v) => s.suara = v,
            ),
            _tile(
              'Getar',
              'Getarkan perangkat',
              s.getar,
              (v) => s.getar = v,
            ),
          ]),
          const SizedBox(height: 24),
          FilledButton(
            onPressed: () {
              Navigator.of(context).pushAndRemoveUntil(
                MaterialPageRoute(builder: (_) => const LoginPage()),
                (_) => false,
              );
            },
            style: FilledButton.styleFrom(
              backgroundColor: C.navy,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
            child: Text(
              'Keluar',
              style: inter(14, w: FontWeight.w600, c: Colors.white),
            ),
          ),
        ],
      ),
    );
  }
}
