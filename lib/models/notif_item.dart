import 'package:raidas_mobile/models/level.dart';

class NotifItem {
  NotifItem({
    required this.level,
    required this.headline,
    required this.desc,
    required this.time,
    required this.tinggi,
    required this.keruh,
    required this.sampah,
    required this.cahaya,
    required this.waktuAmbil,
    this.read = false,
  });

  final Level level;
  final String headline;
  final String desc;
  final String time;
  final String tinggi;
  final String keruh;
  final String sampah;
  final String cahaya;
  final String waktuAmbil;
  bool read;

  String get title => '${level.label}: ${headline.toLowerCase()}';
}