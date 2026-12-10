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

  static const List<int> _intervals = [5, 30, 60, 120];

  static const Map<int, String> _labels = {
    5: '5 Detik',
    30: '30 Menit',
    60: '1 Jam',
    120: '2 Jam',
  };

  static const Color _primaryColor = Color(0xFF1976D2);

  bool _isSaving = false;

  final DatabaseReference _intervalRef = FirebaseDatabase.instance
      .ref('devices/raidas-01/settings/interval_minutes');

  int? _parseCurrentInterval(dynamic rawValue) {
    final value = num.tryParse(rawValue.toString());

    if (value == null) return null;

    // Interval 5 detik disimpan sebagai pecahan menit.
    if ((value * 60 - 5).abs() < 0.1) {
      return 5;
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
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;

    return Card(
      elevation: 0,
      color: isDarkMode ? const Color(0xFF1E293B) : Colors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(
          color: isDarkMode ? Colors.white12 : Colors.grey.shade200,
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
                    color: _primaryColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(
                    Icons.timer_outlined,
                    color: _primaryColor,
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
                          fontWeight: FontWeight.w600,
                          color: isDarkMode
                              ? Colors.white
                              : const Color(0xFF1E293B),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Atur frekuensi pemantauan sensor',
                        style: TextStyle(
                          fontSize: 12,
                          color: isDarkMode
                              ? Colors.white60
                              : Colors.grey.shade600,
                        ),
                      ),
                    ],
                  ),
                ),
                if (_isSaving)
                  const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 16),
            Divider(
              color: isDarkMode ? Colors.white12 : Colors.grey.shade200,
            ),
            const SizedBox(height: 8),
            Text(
              'Pilih interval:',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: isDarkMode ? Colors.white70 : Colors.grey.shade700,
              ),
            ),
            const SizedBox(height: 8),
            StreamBuilder<DatabaseEvent>(
              stream: _intervalRef.onValue,
              builder: (context, snapshot) {
                if (snapshot.hasError) {
                  return const Text(
                    'Gagal memuat pengaturan interval.',
                    style: TextStyle(color: Colors.red),
                  );
                }

                if (!snapshot.hasData) {
                  return const Padding(
                    padding: EdgeInsets.all(16),
                    child: Center(
                      child: CircularProgressIndicator(),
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
                              color: isDarkMode
                                  ? Colors.white
                                  : const Color(0xFF334155),
                            ),
                          ),
                          activeColor: _primaryColor,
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
                color: isDarkMode ? Colors.white54 : Colors.grey.shade600,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
