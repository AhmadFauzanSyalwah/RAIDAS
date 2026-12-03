import 'package:flutter/material.dart';
import 'bagian_judul.dart';
import 'kartu_pembaruan.dart';

class BagianPembaruanDashboard extends StatelessWidget {
  final String waktu;
  final bool adaData;

  const BagianPembaruanDashboard({
    super.key,
    required this.waktu,
    required this.adaData,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const BagianJudul(judul: 'Pembaruan terakhir'),
        KartuPembaruan(
          waktu: waktu,
          adaData: adaData,
        ),
      ],
    );
  }
}
