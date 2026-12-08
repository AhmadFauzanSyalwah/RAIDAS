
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

  static const Color _warnaAppBar = Color(0xFF00007A);
  static const Color _warnaBiru = Color(0xFF2584C7);
  static const Color _warnaHijau = Color(0xFF20A477);

  ARSessionManager? _sessionManager;

  bool _initializing = true;
  bool _markerDetected = false;
  bool _isArViewVisible = true;

  String? _markerName;
  String? _errorMessage;

  List<Offset> _markerCorners = [];

  final DatabaseReference _sensorRef =
      FirebaseDatabase.instance.ref('RAIDAS');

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
        // Marker sudah tidak terlacak.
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

    // Callback deteksi marker yang sudah tersedia sebelumnya tetap dipakai.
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
        if (matrix[row][column].abs() >
            matrix[pivot][column].abs()) {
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

  Widget _sensorPanel(Map<dynamic, dynamic> data) {
    final air = _asMap(data['ketinggian_air']);
    final turbidity = _asMap(data['kekeruhan_air']);
    final light = _asMap(data['pencahayaan']);

    final colors = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: colors.surface,
        borderRadius: BorderRadius.circular(22),
        border: Border.all(
          color: _warnaBiru.withValues(alpha: 0.25),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.18),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: _warnaBiru.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(
                  Icons.sensors_rounded,
                  color: _warnaBiru,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'RAIDAS SENSOR',
                      style: TextStyle(
                        color: colors.onSurface,
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      'Pemantauan drainase real-time',
                      style: TextStyle(
                        fontSize: 12,
                        color: colors.onSurfaceVariant,
                      ),
                    ),
                  ],
                ),
              ),
              const Icon(
                Icons.circle,
                color: _warnaHijau,
                size: 10,
              ),
            ],
          ),
          const SizedBox(height: 18),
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
              const SizedBox(width: 10),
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
          const SizedBox(height: 10),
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
            height: 20,
            color: colors.outlineVariant,
          ),
          _sensorRow(
            Icons.lightbulb_rounded,
            'Lampu perangkat',
            light['status_lampu']?.toString() ?? '--',
            'Status perangkat',
          ),
        ],
      ),
    );
  }

  Widget _metricCard({
    required IconData icon,
    required String label,
    required String value,
    required String status,
  }) {
    final colors = Theme.of(context).colorScheme;

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: _warnaBiru.withValues(alpha: 0.07),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            icon,
            color: _warnaBiru,
            size: 20,
          ),
          const SizedBox(height: 8),
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: colors.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.bold,
              color: colors.onSurface,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            status,
            style: const TextStyle(
              fontSize: 11,
              color: _warnaHijau,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _sensorRow(
    IconData icon,
    String title,
    String value,
    String status,
  ) {
    final colors = Theme.of(context).colorScheme;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        children: [
          const SizedBox(width: 0),
          Icon(
            icon,
            color: _warnaBiru,
            size: 20,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 12,
                    color: colors.onSurfaceVariant,
                  ),
                ),
                Text(
                  status,
                  style: TextStyle(
                    color: colors.onSurface,
                    fontWeight: FontWeight.w600,
                    fontSize: 13,
                  ),
                ),
              ],
            ),
          ),
          Text(
            value,
            style: TextStyle(
              color: colors.onSurface,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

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
                  ),
                );
              }

              if (!snapshot.hasData ||
                  snapshot.data!.snapshot.value == null) {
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
    return Scaffold(
      appBar: AppBar(
        backgroundColor: _warnaAppBar,
        foregroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        systemOverlayStyle: const SystemUiOverlayStyle(
          statusBarColor: _warnaAppBar,
          statusBarIconBrightness: Brightness.light,
          statusBarBrightness: Brightness.dark,
        ),
        leading: IconButton(
          onPressed: () {
            raidasDrawerKey.currentState?.openDrawer();
          },
          icon: const Icon(
            Icons.menu_rounded,
            color: Colors.white,
          ),
          tooltip: 'Buka menu',
        ),
        title: const Text(
          'RAIDAS Augmented Reality',
          style: TextStyle(
            color: Colors.white,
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
                    color: _markerDetected
                        ? Colors.greenAccent
                        : Colors.white,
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
                color: Colors.red.shade100,
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Text(_errorMessage!),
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
                        style: TextStyle(color: Colors.white),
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
