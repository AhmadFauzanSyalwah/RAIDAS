import 'package:firebase_database/firebase_database.dart';
import 'package:flutter/material.dart';
import 'package:raidas_mobile/services/control_service.dart';

class IntervalPemantauanCard extends StatefulWidget {
  const IntervalPemantauanCard({super.key});

  @override
  State<IntervalPemantauanCard> createState() => _IntervalPemantauanCardState();
}

class _IntervalPemantauanCardState extends State<IntervalPemantauanCard> {
  final ControlService _controlService = ControlService();

  static const List<int> _intervals = [10, 30, 60, 120];

  static const Map<int, String> _labels = {
    10: '10 Detik',
    30: '30 Menit',
    60: '1 Jam',
    120: '2 Jam',
  };

  bool _isSaving = false;

  final DatabaseReference _intervalRef = FirebaseDatabase.instance
      .ref('devices/raidas-01/settings/interval_minutes');

  int? _parseCurrentInterval(dynamic rawValue) {
    final value = num.tryParse(rawValue.toString());

    if (value == null) return null;

    // Interval 10 detik disimpan sebagai pecahan menit.
    if ((value * 60 - 10).abs() < 0.1) {
      return 10;
    }

    for (final interval in [30, 60, 120]) {
      if ((value - interval).abs() < 0.1) {
        return interval;
      }
    }

    return null;
  }

  Future<void> _ubahInterval(int interval) async {
    if (_isSaving) return;

    setState(() {
      _isSaving = true;
    });

    try {
      await _controlService.setInterval(interval);

      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Interval pemantauan berhasil diubah menjadi '
            '${_labels[interval]}.',
            style: const TextStyle(
              fontWeight: FontWeight.w600,
            ),
          ),
          backgroundColor: Colors.green,
        ),
      );
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            e.toString().replaceFirst('Exception: ', ''),
            style: const TextStyle(
              fontWeight: FontWeight.w600,
            ),
          ),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) {
        setState(() {
          _isSaving = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDarkMode = theme.brightness == Brightness.dark;

    final warnaAksen = colors.primary;
    final warnaBorder = colors.outlineVariant.withValues(
      alpha: isDarkMode ? 0.65 : 0.8,
    );

    return Card(
      elevation: isDarkMode ? 1 : 0,
      shadowColor: Colors.black.withValues(alpha: 0.12),
      color: colors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: warnaBorder,
        ),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: warnaAksen.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    Icons.timer_outlined,
                    color: warnaAksen,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Interval Pemantauan',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w700,
                          color: colors.onSurface,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Atur frekuensi pemantauan sensor',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: colors.onSurfaceVariant,
                        ),
                      ),
                    ],
                  ),
                ),
                if (_isSaving)
                  SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: warnaAksen,
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 16),
            Divider(
              color: warnaBorder,
            ),
            const SizedBox(height: 8),
            Text(
              'Pilih interval:',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: colors.onSurfaceVariant,
              ),
            ),
            const SizedBox(height: 8),
            StreamBuilder<DatabaseEvent>(
              stream: _intervalRef.onValue,
              builder: (context, snapshot) {
                if (snapshot.hasError) {
                  return Text(
                    'Gagal memuat pengaturan interval.',
                    style: TextStyle(
                      color: colors.error,
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                    ),
                  );
                }

                if (!snapshot.hasData) {
                  return Padding(
                    padding: const EdgeInsets.all(16),
                    child: Center(
                      child: CircularProgressIndicator(
                        color: warnaAksen,
                      ),
                    ),
                  );
                }

                final currentInterval = _parseCurrentInterval(
                  snapshot.data!.snapshot.value,
                );

                return RadioGroup<int>(
                  groupValue: currentInterval,
                  onChanged: (value) {
                    if (_isSaving) return;

                    if (value != null &&
                        value != currentInterval &&
                        _intervals.contains(value)) {
                      _ubahInterval(value);
                    }
                  },
                  child: Column(
                    children: _intervals.map((interval) {
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: RadioListTile<int>(
                          value: interval,
                          title: Text(
                            _labels[interval]!,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              color: colors.onSurface,
                            ),
                          ),
                          activeColor: warnaAksen,
                          contentPadding: EdgeInsets.zero,
                          dense: true,
                        ),
                      );
                    }).toList(),
                  ),
                );
              },
            ),
            const SizedBox(height: 4),
            Text(
              'Pengaturan ini juga berlaku pada sistem pemantauan RAIDAS.',
              style: TextStyle(
                fontSize: 11,
                height: 1.5,
                fontWeight: FontWeight.w600,
                color: colors.onSurfaceVariant,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
