
import 'dart:async';

import 'package:ar_flutter_plugin_plus/datatypes/config_planedetection.dart';
import 'package:ar_flutter_plugin_plus/managers/ar_anchor_manager.dart';
import 'package:ar_flutter_plugin_plus/managers/ar_location_manager.dart';
import 'package:ar_flutter_plugin_plus/managers/ar_object_manager.dart';
import 'package:ar_flutter_plugin_plus/managers/ar_session_manager.dart';
import 'package:ar_flutter_plugin_plus/widgets/ar_view.dart';
import 'package:firebase_database/firebase_database.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../widgets/navigation/raidas_drawer_key.dart';

class ArRaidasPage extends StatefulWidget {
  const ArRaidasPage({super.key});

  @override
  State<ArRaidasPage> createState() => _ArRaidasPageState();
}

class _ArRaidasPageState extends State<ArRaidasPage>
    with WidgetsBindingObserver {
  static const double _cardWidth = 320;
  static const double _cardHeight = 320;

  static const Color _warnaHijau = Color(0xFF20A477);
  static const Color _warnaBiru = Color(0xFF2962DF);
  static const Color _warnaBiruMuda = Color(0xFFEEF3FF);
  static const Color _warnaNavy = Color(0xFF172B55);
  static const Color _warnaAbu = Color(0xFF64748B);
  static const Color _warnaBorder = Color(0xFFDCE7FF);

  ARSessionManager? _sessionManager;

  bool _initializing = true;
  bool _markerDetected = false;
  bool _isArViewVisible = true;

  String? _markerName;
  String? _errorMessage;

  List<Offset> _markerCorners = [];

  final DatabaseReference _sensorRef = FirebaseDatabase.instance.ref('RAIDAS');

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) {
      unawaited(_deactivateArView());
    } else if (state == AppLifecycleState.resumed) {
      if (mounted && !_isArViewVisible) {
        setState(() {
          _isArViewVisible = true;
          _initializing = true;
          _markerDetected = false;
          _markerName = null;
          _markerCorners = [];
          _errorMessage = null;
        });
      }
    }
  }

  Future<void> _deactivateArView() async {
    final sessionManager = _sessionManager;
    _sessionManager = null;

    if (mounted && _isArViewVisible) {
      setState(() {
        _isArViewVisible = false;
        _initializing = true;
        _markerDetected = false;
        _markerName = null;
        _markerCorners = [];
      });
    }

    try {
      await sessionManager?.dispose();
    } catch (_) {}
  }

  void _onARViewCreated(
    ARSessionManager sessionManager,
    ARObjectManager objectManager,
    ARAnchorManager anchorManager,
    ARLocationManager locationManager,
  ) {
    _sessionManager = sessionManager;

    sessionManager.onImageTrackingConfigured = (success) {
      if (!mounted || !_isArViewVisible) return;

      setState(() {
        _initializing = false;

        if (!success) {
          _errorMessage = 'Konfigurasi image tracking gagal.';
        }
      });
    };

    // Menerima empat sudut marker dari ARCore.
    sessionManager.onImageProjectionUpdated = (imageName, corners) {
      if (!mounted || !_isArViewVisible) return;

      if (corners.isEmpty) {
        if (_markerName == imageName) {
          setState(() {
            _markerDetected = false;
            _markerName = null;
            _markerCorners = [];
          });
        }
        return;
      }

      if (corners.length != 4) return;

      setState(() {
        _markerDetected = true;
        _markerName = imageName;
        _markerCorners = List<Offset>.from(corners);
      });
    };

    // Callback deteksi marker tetap dipertahankan.
    sessionManager.onImageDetected = (imageName, transformation) {
      if (!mounted || !_isArViewVisible) return;

      if (!_markerDetected || _markerName != imageName) {
        setState(() {
          _markerDetected = true;
          _markerName = imageName;
        });
      }
    };

    try {
      sessionManager.onInitialize(
        showFeaturePoints: false,
        showPlanes: false,
        customPlaneTexturePath: 'Images/triangle.png',
        showWorldOrigin: false,
        handleTaps: false,
        trackingImagePaths: const [
          'assets/LOGO_AR.jpeg',
        ],
        continuousImageTracking: true,
        imageTrackingUpdateIntervalMs: 100,
        lightIntensityMultiplier: 1000,
      );

      objectManager.onInitialize();
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _initializing = false;
        _errorMessage = 'Gagal memulai AR: $e';
      });
    }
  }

  Map<dynamic, dynamic> _asMap(dynamic value) {
    if (value is Map) return value;
    return <dynamic, dynamic>{};
  }

  String _formatValue(dynamic value, {String suffix = ''}) {
    if (value == null) return '--';

    if (value is num) {
      return '${value.toStringAsFixed(value is double ? 1 : 0)}$suffix';
    }

    return '$value$suffix';
  }

  // Menghitung homography dari persegi kartu ke empat sudut marker.
  List<double>? _solveHomography(List<Offset> destination) {
    if (destination.length != 4) return null;

    final source = [
      const Offset(0, 0),
      const Offset(_cardWidth, 0),
      const Offset(_cardWidth, _cardHeight),
      const Offset(0, _cardHeight),
    ];

    final matrix = List.generate(
      8,
      (_) => List<double>.filled(9, 0),
    );

    for (var i = 0; i < 4; i++) {
      final x = source[i].dx;
      final y = source[i].dy;
      final u = destination[i].dx;
      final v = destination[i].dy;

      matrix[i * 2] = [
        x,
        y,
        1,
        0,
        0,
        0,
        -u * x,
        -u * y,
        u,
      ];

      matrix[i * 2 + 1] = [
        0,
        0,
        0,
        x,
        y,
        1,
        -v * x,
        -v * y,
        v,
      ];
    }

    // Eliminasi Gauss-Jordan untuk menyelesaikan 8 persamaan.
    for (var column = 0; column < 8; column++) {
      var pivot = column;

      for (var row = column + 1; row < 8; row++) {
        if (matrix[row][column].abs() > matrix[pivot][column].abs()) {
          pivot = row;
        }
      }

      if (matrix[pivot][column].abs() < 1e-10) {
        return null;
      }

      final temporary = matrix[column];
      matrix[column] = matrix[pivot];
      matrix[pivot] = temporary;

      final divisor = matrix[column][column];

      for (var j = column; j < 9; j++) {
        matrix[column][j] /= divisor;
      }

      for (var row = 0; row < 8; row++) {
        if (row == column) continue;

        final factor = matrix[row][column];

        for (var j = column; j < 9; j++) {
          matrix[row][j] -= factor * matrix[column][j];
        }
      }
    }

    return List.generate(8, (index) => matrix[index][8]);
  }

  Matrix4? _createPerspectiveTransform(
    List<Offset> corners,
    double minX,
    double minY,
  ) {
    if (corners.length != 4) return null;

    final relativeCorners = corners.map((point) {
      return Offset(
        point.dx - minX,
        point.dy - minY,
      );
    }).toList();

    if (relativeCorners.any(
      (point) => !point.dx.isFinite || !point.dy.isFinite,
    )) {
      return null;
    }

    final homography = _solveHomography(relativeCorners);

    if (homography == null) return null;

    return Matrix4.identity()
      ..setEntry(0, 0, homography[0])
      ..setEntry(0, 1, homography[1])
      ..setEntry(0, 3, homography[2])
      ..setEntry(1, 0, homography[3])
      ..setEntry(1, 1, homography[4])
      ..setEntry(1, 3, homography[5])
      ..setEntry(3, 0, homography[6])
      ..setEntry(3, 1, homography[7]);
  }

  // Panel utama sensor AR.
  Widget _sensorPanel(Map<dynamic, dynamic> data) {
    final air = _asMap(data['ketinggian_air']);
    final turbidity = _asMap(data['kekeruhan_air']);
    final light = _asMap(data['pencahayaan']);

    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final backgroundColor = isDark ? colors.surface : Colors.white;

    final borderColor = isDark ? colors.outlineVariant : _warnaBorder;

    return Container(
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: borderColor,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: isDark ? 0.24 : 0.10,
            ),
            blurRadius: 16,
            offset: const Offset(0, 5),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            // Header biru RAIDAS.
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(
                horizontal: 14,
                vertical: 12,
              ),
              color: _warnaBiru,
              child: Row(
                children: [
                  Container(
                    width: 38,
                    height: 38,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(11),
                    ),
                    child: const Icon(
                      Icons.sensors_rounded,
                      color: Colors.white,
                      size: 21,
                    ),
                  ),
                  const SizedBox(width: 10),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'RAIDAS SENSOR',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 14,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 0.4,
                          ),
                        ),
                        SizedBox(height: 3),
                        Text(
                          'Pemantauan drainase real-time',
                          style: TextStyle(
                            color: Colors.white70,
                            fontSize: 10,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const Icon(
                    Icons.circle,
                    color: Colors.greenAccent,
                    size: 9,
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: _metricCard(
                          icon: Icons.water_drop_rounded,
                          label: 'Ketinggian Air',
                          value: _formatValue(
                            air['tinggi_air_cm'],
                            suffix: ' cm',
                          ),
                          status: air['status_air']?.toString() ??
                              'Belum diketahui',
                        ),
                      ),
                      const SizedBox(width: 9),
                      Expanded(
                        child: _metricCard(
                          icon: Icons.opacity_rounded,
                          label: 'Kekeruhan',
                          value: 'ADC ${turbidity['nilai_adc'] ?? '--'}',
                          status: turbidity['status_kekeruhan']?.toString() ??
                              'Belum diketahui',
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 9),
                  _sensorRow(
                    Icons.light_mode_rounded,
                    'Pencahayaan',
                    _formatValue(
                      light['intensitas_cahaya'],
                      suffix: ' lux',
                    ),
                    light['status_cahaya']?.toString() ?? 'Tidak diketahui',
                  ),
                  Divider(
                    height: 16,
                    color: isDark ? colors.outlineVariant : _warnaBorder,
                  ),
                  _sensorRow(
                    Icons.lightbulb_rounded,
                    'Lampu perangkat',
                    light['status_lampu']?.toString() ?? '--',
                    'Status perangkat',
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Kartu metrik ketinggian air dan kekeruhan.
  Widget _metricCard({
    required IconData icon,
    required String label,
    required String value,
    required String status,
  }) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final tileColor = isDark ? colors.surfaceContainerHighest : _warnaBiruMuda;

    final textColor = isDark ? colors.onSurface : _warnaNavy;

    final secondaryTextColor = isDark ? colors.onSurfaceVariant : _warnaAbu;

    final borderColor =
        isDark ? colors.outlineVariant : _warnaBiru.withValues(alpha: 0.12);

    return Container(
      padding: const EdgeInsets.all(11),
      decoration: BoxDecoration(
        color: tileColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: borderColor,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: _warnaBiru.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(9),
            ),
            child: Icon(
              icon,
              color: isDark ? colors.primary : _warnaBiru,
              size: 19,
            ),
          ),
          const SizedBox(height: 7),
          Text(
            label,
            style: TextStyle(
              fontSize: 10,
              color: secondaryTextColor,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 3),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: textColor,
              ),
            ),
          ),
          const SizedBox(height: 4),
          Text(
            status,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 9,
              color: _warnaHijau,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }

  // Baris informasi pencahayaan dan lampu.
  Widget _sensorRow(
    IconData icon,
    String title,
    String value,
    String status,
  ) {
    final colors = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final primaryText = isDark ? colors.onSurface : _warnaNavy;

    final secondaryText = isDark ? colors.onSurfaceVariant : _warnaAbu;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: _warnaBiru.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(9),
            ),
            child: Icon(
              icon,
              color: isDark ? colors.primary : _warnaBiru,
              size: 17,
            ),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 10,
                    color: secondaryText,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  status,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    color: primaryText,
                    fontWeight: FontWeight.w700,
                    fontSize: 11,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 5),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: primaryText,
                fontWeight: FontWeight.w800,
                fontSize: 11,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // Menampilkan kartu sensor mengikuti perspektif marker.
  Widget _buildProjectedSensorCard() {
    if (!_markerDetected || _markerCorners.length != 4) {
      return const SizedBox.shrink();
    }

    final corners = _markerCorners;

    final minX =
        corners.map((point) => point.dx).reduce((a, b) => a < b ? a : b);

    final minY =
        corners.map((point) => point.dy).reduce((a, b) => a < b ? a : b);

    final transform = _createPerspectiveTransform(
      corners,
      minX,
      minY,
    );

    if (transform == null) {
      return const SizedBox.shrink();
    }

    return Positioned(
      left: minX,
      top: minY,
      child: Transform(
        alignment: Alignment.topLeft,
        transform: transform,
        transformHitTests: false,
        child: SizedBox(
          width: _cardWidth,
          height: _cardHeight,
          child: StreamBuilder<DatabaseEvent>(
            stream: _sensorRef.onValue,
            builder: (context, snapshot) {
              if (snapshot.hasError) {
                return const Center(
                  child: Text(
                    'Tidak dapat membaca data sensor Firebase.',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                );
              }

              if (!snapshot.hasData || snapshot.data!.snapshot.value == null) {
                return const Center(
                  child: CircularProgressIndicator(),
                );
              }

              final data = _asMap(
                snapshot.data!.snapshot.value,
              );

              return FittedBox(
                fit: BoxFit.contain,
                alignment: Alignment.topLeft,
                child: SizedBox(
                  width: _cardWidth,
                  child: _sensorPanel(data),
                ),
              );
            },
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    unawaited(_sessionManager?.dispose() ?? Future.value());
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    final isDark = theme.brightness == Brightness.dark;

    final appBarColor = isDark ? colors.surface : _warnaBiru;
    final foregroundColor = isDark ? colors.onSurface : Colors.white;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: appBarColor,
        foregroundColor: foregroundColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        systemOverlayStyle: SystemUiOverlayStyle(
          statusBarColor: appBarColor,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        leading: IconButton(
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
          icon: const Icon(Icons.menu_rounded),
          tooltip: 'Buka menu',
        ),
        title: Text(
          'RAIDAS Augmented Reality',
          style: TextStyle(
            color: foregroundColor,
            fontSize: 18,
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
      body: Stack(
        children: [
          if (_isArViewVisible)
            ARView(
              key: const ValueKey('raidas_ar_view'),
              onARViewCreated: _onARViewCreated,
              planeDetectionConfig: PlaneDetectionConfig.none,
            ),

          // Kartu sensor 2D mengikuti perspektif marker.
          _buildProjectedSensorCard(),

          Positioned(
            top: 16,
            left: 16,
            right: 16,
            child: Container(
              padding: const EdgeInsets.symmetric(
                horizontal: 14,
                vertical: 12,
              ),
              decoration: BoxDecoration(
                color: Colors.black.withValues(alpha: 0.72),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Row(
                children: [
                  Icon(
                    _markerDetected
                        ? Icons.check_circle
                        : Icons.center_focus_weak,
                    color: _markerDetected ? Colors.greenAccent : Colors.white,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      _markerDetected
                          ? 'Marker RAIDAS terdeteksi: ${_markerName ?? ''}'
                          : 'Arahkan kamera ke marker logo RAIDAS',
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),

          if (_errorMessage != null)
            Positioned(
              left: 16,
              right: 16,
              top: 90,
              child: Card(
                color: isDark ? const Color(0xFF5B2525) : Colors.red.shade100,
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Text(
                    _errorMessage!,
                    style: TextStyle(
                      color: isDark ? Colors.white : Colors.red.shade900,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            ),

          if (_initializing)
            Positioned.fill(
              child: Container(
                color: Colors.black54,
                child: const Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      CircularProgressIndicator(
                        color: Colors.white,
                      ),
                      SizedBox(height: 12),
                      Text(
                        'Menyiapkan kamera AR...',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
