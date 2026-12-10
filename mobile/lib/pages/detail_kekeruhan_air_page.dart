import 'package:firebase_database/firebase_database.dart';
import 'package:flutter/material.dart';

class DetailKekeruhanAirPage extends StatelessWidget {
  const DetailKekeruhanAirPage({super.key});

  static const Color navy = Color(0xFF00007A);

  Color _warnaTeks(BuildContext context) =>
      Theme.of(context).colorScheme.onSurface;

  Color _warnaSekunder(BuildContext context) =>
      Theme.of(context).colorScheme.onSurfaceVariant;

  Color _warnaPermukaan(BuildContext context) =>
      Theme.of(context).colorScheme.surface;

  Color _warnaGaris(BuildContext context) =>
      Theme.of(context).colorScheme.outlineVariant;

  String _nilai(dynamic value) {
    if (value == null || value.toString().trim().isEmpty) {
      return 'Belum tersedia';
    }

    return value.toString();
  }

  String _angka(dynamic value) {
    if (value == null) return 'Belum tersedia';

    final angka =
        value is num ? value.toDouble() : double.tryParse(value.toString());

    if (angka == null) return _nilai(value);

    if (angka == angka.roundToDouble()) {
      return angka.toInt().toString();
    }

    return angka
        .toStringAsFixed(3)
        .replaceAll(RegExp(r'0+$'), '')
        .replaceAll(RegExp(r'\.$'), '')
        .replaceAll('.', ',');
  }

  Widget _kartu({
    required BuildContext context,
    required String judul,
    required Widget isi,
  }) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: _warnaPermukaan(context),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: _warnaGaris(context).withValues(alpha: 0.35),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: isDark ? 0.12 : 0.04,
            ),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            judul,
            style: TextStyle(
              color: _warnaTeks(context),
              fontSize: 16,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 16),
          isi,
        ],
      ),
    );
  }

  Widget _baris(
    BuildContext context,
    String label,
    String nilai,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                color: _warnaSekunder(context),
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              nilai,
              textAlign: TextAlign.end,
              style: TextStyle(
                color: _warnaTeks(context),
                fontSize: 13,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _isiSensor(
    BuildContext context,
    Map<dynamic, dynamic> sensor,
  ) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _kartu(
          context: context,
          judul: 'Kekeruhan Air',
          isi: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Nilai ADC',
                style: TextStyle(
                  color: _warnaSekunder(context),
                  fontSize: 13,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                _angka(sensor['nilai_adc']),
                style: TextStyle(
                  color: _warnaTeks(context),
                  fontSize: 36,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                'ADC',
                style: TextStyle(
                  color: _warnaSekunder(context),
                  fontSize: 12,
                ),
              ),
              const SizedBox(height: 22),
              _baris(
                context,
                'Tegangan ADC',
                '${_angka(sensor['tegangan_adc'])} V',
              ),
              _baris(
                context,
                'Tegangan sensor',
                '${_angka(sensor['tegangan_sensor'])} V',
              ),
              _baris(
                context,
                'Status sensor',
                _nilai(
                  sensor['status_sensor_keruh'] ?? sensor['status_sensor'],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        _kartu(
          context: context,
          judul: 'Informasi Kalibrasi',
          isi: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(
                Icons.info_outline,
                color: _warnaSekunder(context),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Nilai NTU belum tersedia karena sensor '
                  'belum dikalibrasi.',
                  style: TextStyle(
                    color: _warnaSekunder(context),
                    fontSize: 13,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      backgroundColor: colors.surfaceContainerLowest,
      appBar: AppBar(
        backgroundColor: isDark ? colors.surface : navy,
        foregroundColor: isDark ? colors.onSurface : Colors.white,
        elevation: 0,
        title: const Text(
          'Detail Kekeruhan Air',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
          ),
        ),
      ),
      body: StreamBuilder<DatabaseEvent>(
        stream: FirebaseDatabase.instance.ref('RAIDAS/kekeruhan_air').onValue,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return Center(
              child: CircularProgressIndicator(
                color: colors.primary,
              ),
            );
          }

          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(
                  'Gagal mengambil data Firebase:\n${snapshot.error}',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: colors.onSurface,
                  ),
                ),
              ),
            );
          }

          final raw = snapshot.data?.snapshot.value;

          if (raw is! Map) {
            return Center(
              child: Text(
                'Data sensor kekeruhan belum tersedia.',
                style: TextStyle(
                  color: colors.onSurfaceVariant,
                ),
              ),
            );
          }

          return _isiSensor(
            context,
            Map<dynamic, dynamic>.from(raw),
          );
        },
      ),
    );
  }
}
