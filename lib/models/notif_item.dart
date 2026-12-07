import 'package:raidas_mobile/models/level.dart';

class NotifItem {
  NotifItem({
    required this.level,
    required this.headline,
    required this.desc,
    required this.waktu,
    required this.tinggi,
    required this.keruh,
    required this.sampah,
    required this.cahaya,
    this.read = false,
  });

  final Level level;
  final String headline;
  final String desc;
  final DateTime waktu;
  final String tinggi;
  final String keruh;
  final String sampah;
  final String cahaya;
  bool read;

  String get time {
    return '${waktu.hour.toString().padLeft(2, '0')}:'
        '${waktu.minute.toString().padLeft(2, '0')}';
  }

  String get tanggal {
    const bulan = [
      'Januari',
      'Februari',
      'Maret',
      'April',
      'Mei',
      'Juni',
      'Juli',
      'Agustus',
      'September',
      'Oktober',
      'November',
      'Desember',
    ];

    return '${waktu.day} ${bulan[waktu.month - 1]} ${waktu.year}';
  }

  String get waktuAmbil => '$tanggal · $time';

  String get title => '${level.label}: ${headline.toLowerCase()}';
}
