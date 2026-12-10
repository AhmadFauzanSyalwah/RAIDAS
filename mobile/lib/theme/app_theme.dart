import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class C {
  static const Color navy = Color(0xFF2962DF);
  static const Color navy2 = Color(0xFF10143A);
  static const Color blue = Color(0xFF2962DF);
  static const Color page = Color(0xFFEEF0FA);
  static const Color panel = Color(0xFFDADFEC);
  static const Color tx = Color(0xFF0F1340);
  static const Color mu = Color(0xFF5B6192);
  static const Color bd = Color(0xFFD5D9EA);
  static const Color green = Color(0xFF00B050);
  static const Color detect = Color(0xFF00E060);
}

TextStyle mont(
  double size, {
  FontWeight w = FontWeight.w700,
  Color c = C.tx,
}) =>
    GoogleFonts.montserrat(
      fontSize: size,
      fontWeight: w,
      color: c,
    );

TextStyle inter(
  double size, {
  FontWeight w = FontWeight.w600,
  Color c = C.tx,
}) =>
    GoogleFonts.inter(
      fontSize: size,
      fontWeight: w,
      color: c,
    );
