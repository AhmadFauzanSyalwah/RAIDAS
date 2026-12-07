import 'dart:math' show sqrt;

import 'package:ar_flutter_plugin_plus/datatypes/config_planedetection.dart';
import 'package:ar_flutter_plugin_plus/models/ar_anchor.dart';
import 'package:ar_flutter_plugin_plus/models/ar_hittest_result.dart';
import 'package:ar_flutter_plugin_plus/utils/json_converters.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:vector_math/vector_math_64.dart';

// Type definitions to enforce a consistent use of the API.
typedef ARHitResultHandler = void Function(List<ARHitTestResult> hits);

typedef ARImageDetectionResultHandler = void Function(
  String imageName,
  Matrix4 transformation,
);

typedef ARImageProjectionResultHandler = void Function(
  String imageName,
  List<Offset> corners,
);

typedef ARTrackingStateHandler = void Function(String state, String reason);

typedef ARImageTrackingConfiguredHandler = void Function(bool success);

/// Manages the session configuration, parameters and events of an [ARView].
class ARSessionManager {
  /// Platform channel used for communication from and to [ARSessionManager].
  late MethodChannel _channel;

  /// Debugging status flag. If true, all platform calls are printed.
  final bool debug;

  /// Context of the [ARView] widget that this manager is attributed to.
  final BuildContext buildContext;

  /// Determines the types of planes ARCore and ARKit should show.
  final PlaneDetectionConfig planeDetectionConfig;

  /// Receives hit results from tracked planes or feature points.
  late ARHitResultHandler onPlaneOrPointTap;

  /// Receives detection results when tracked images are detected.
  ARImageDetectionResultHandler? onImageDetected;

  /// Receives the four projected screen corners of a tracked image.
  /// An empty list indicates that the image is no longer tracked.
  ARImageProjectionResultHandler? onImageProjectionUpdated;

  /// Receives tracking state updates from the platform.
  ARTrackingStateHandler? onTrackingStateChanged;

  /// Receives a callback when image tracking database configuration finishes.
  ARImageTrackingConfiguredHandler? onImageTrackingConfigured;

  ARSessionManager(
    int id,
    this.buildContext,
    this.planeDetectionConfig, {
    this.debug = false,
  }) {
    _channel = MethodChannel('arsession_$id');
    _channel.setMethodCallHandler(_platformCallHandler);

    if (debug) {
      print('ARSessionManager initialized');
    }
  }

  /// Returns the camera pose in Matrix4 format with respect to the world
  /// coordinate system of the [ARView].
  Future<Matrix4?> getCameraPose() async {
    try {
      final serializedCameraPose =
          await _channel.invokeMethod<List<dynamic>>('getCameraPose', {});

      return MatrixConverter().fromJson(serializedCameraPose!);
    } catch (e) {
      print('Error caught: $e');
      return null;
    }
  }

  /// Returns the given anchor pose in Matrix4 format with respect to the world
  /// coordinate system of the [ARView].
  Future<Matrix4?> getPose(ARAnchor anchor) async {
    try {
      if (anchor.name.isEmpty) {
        throw Exception('Anchor can not be resolved. Anchor name is empty.');
      }

      final serializedCameraPose =
          await _channel.invokeMethod<List<dynamic>>('getAnchorPose', {
        'anchorId': anchor.name,
      });

      return MatrixConverter().fromJson(serializedCameraPose!);
    } catch (e) {
      print('Error caught: $e');
      return null;
    }
  }

  /// Returns the distance in meters between two anchors.
  Future<double?> getDistanceBetweenAnchors(
    ARAnchor anchor1,
    ARAnchor anchor2,
  ) async {
    final anchor1Pose = await getPose(anchor1);
    final anchor2Pose = await getPose(anchor2);

    final anchor1Translation = anchor1Pose?.getTranslation();
    final anchor2Translation = anchor2Pose?.getTranslation();

    if (anchor1Translation != null && anchor2Translation != null) {
      return getDistanceBetweenVectors(
        anchor1Translation,
        anchor2Translation,
      );
    }

    return null;
  }

  /// Returns the distance between an anchor and the device camera.
  Future<double?> getDistanceFromAnchor(ARAnchor anchor) async {
    final cameraPose = await getCameraPose();
    final anchorPose = await getPose(anchor);

    final cameraTranslation = cameraPose?.getTranslation();
    final anchorTranslation = anchorPose?.getTranslation();

    if (anchorTranslation != null && cameraTranslation != null) {
      return getDistanceBetweenVectors(
        anchorTranslation,
        cameraTranslation,
      );
    }

    return null;
  }

  /// Returns the distance between two vectors.
  double getDistanceBetweenVectors(Vector3 vector1, Vector3 vector2) {
    final dx = vector1.x - vector2.x;
    final dy = vector1.y - vector2.y;
    final dz = vector1.z - vector2.z;

    return sqrt(dx * dx + dy * dy + dz * dz);
  }

  Future<void> _platformCallHandler(MethodCall call) {
    if (debug) {
      print('_platformCallHandler call ${call.method} ${call.arguments}');
    }

    try {
      switch (call.method) {
        case 'onError':
          onError(call.arguments[0]);
          print(call.arguments);
          break;

        case 'onPlaneOrPointTap':
          final rawHitTestResults = call.arguments as List<dynamic>;

          final serializedHitTestResults = rawHitTestResults
              .map(
                (hitTestResult) => Map<String, dynamic>.from(hitTestResult),
              )
              .toList();

          final hitTestResults = serializedHitTestResults
              .map((e) => ARHitTestResult.fromJson(e))
              .toList();

          onPlaneOrPointTap(hitTestResults);
          break;

        case 'onImageDetected':
          if (onImageDetected != null) {
            final arguments = call.arguments as Map<dynamic, dynamic>;
            final imageName = arguments['imageName'] as String;

            final transformation = MatrixConverter().fromJson(
              arguments['transformation'] as List<dynamic>,
            );

            onImageDetected!(imageName, transformation);
          }
          break;

        case 'onImageProjectionUpdated':
          if (onImageProjectionUpdated != null) {
            final arguments = call.arguments as Map<dynamic, dynamic>;
            final imageName = arguments['imageName'] as String;
            final rawCorners = arguments['corners'] as List<dynamic>;

            final corners = rawCorners.map((point) {
              final coordinates = point as Map<dynamic, dynamic>;

              return Offset(
                (coordinates['x'] as num).toDouble(),
                (coordinates['y'] as num).toDouble(),
              );
            }).toList();

            // Terima empat sudut marker atau daftar kosong saat tracking hilang.
            if (corners.isEmpty || corners.length == 4) {
              onImageProjectionUpdated!(imageName, corners);
            }
          }
          break;

        case 'onTrackingState':
          if (onTrackingStateChanged != null) {
            final arguments = call.arguments as Map<dynamic, dynamic>;
            final state = arguments['state'] as String;
            final reason = arguments['reason'] as String? ?? 'NONE';

            onTrackingStateChanged!(state, reason);
          }
          break;

        case 'onImageTrackingConfigured':
          if (onImageTrackingConfigured != null) {
            final arguments = call.arguments as Map<dynamic, dynamic>;
            final success = arguments['success'] as bool? ?? true;

            onImageTrackingConfigured!(success);
          }
          break;

        case 'dispose':
          _channel.invokeMethod<void>('dispose');
          break;

        default:
          if (debug) {
            print('Unimplemented method ${call.method}');
          }
      }
    } catch (e) {
      print('Error caught: $e');
    }

    return Future.value();
  }

  /// Initializes the platform-specific AR view.
  Future<void> onInitialize({
    bool showAnimatedGuide = true,
    bool autoHideCoachingOverlay = true,
    bool showFeaturePoints = false,
    bool showPlanes = true,
    String? customPlaneTexturePath,
    bool showWorldOrigin = false,
    bool handleTaps = true,
    bool handlePans = false,
    bool handleRotation = false,
    List<String>? trackingImagePaths,
    bool continuousImageTracking = false,
    int imageTrackingUpdateIntervalMs = 100,
    double lightIntensityMultiplier = 1.0,
  }) async {
    await _channel.invokeMethod<void>('init', {
      'showAnimatedGuide': showAnimatedGuide,
      'autoHideCoachingOverlay': autoHideCoachingOverlay,
      'showFeaturePoints': showFeaturePoints,
      'planeDetectionConfig': planeDetectionConfig.index,
      'showPlanes': showPlanes,
      'customPlaneTexturePath': customPlaneTexturePath,
      'showWorldOrigin': showWorldOrigin,
      'handleTaps': handleTaps,
      'handlePans': handlePans,
      'handleRotation': handleRotation,
      'trackingImagePaths': trackingImagePaths,
      'continuousImageTracking': continuousImageTracking,
      'imageTrackingUpdateIntervalMs': imageTrackingUpdateIntervalMs,
      'lightIntensityMultiplier': lightIntensityMultiplier,
    });
  }

  /// Adjusts the lighting intensity multiplier for the AR scene.
  Future<void> setLightIntensityMultiplier(double multiplier) async {
    try {
      await _channel.invokeMethod<void>(
        'setLightIntensityMultiplier',
        {
          'multiplier': multiplier,
        },
      );
    } catch (e) {
      print('Error caught: $e');
    }
  }

  /// Precompiles and caches the image tracking database asynchronously.
  Future<bool> precompileImageTrackingDatabase(
    List<String> trackingImagePaths,
  ) async {
    try {
      final result = await _channel.invokeMethod<bool>(
        'precompileImageTrackingDatabase',
        {'trackingImagePaths': trackingImagePaths},
      );

      return result ?? false;
    } catch (e) {
      print('Error caught: $e');
      return false;
    }
  }

  /// Updates image tracking settings after initialization.
  Future<void> updateImageTrackingSettings({
    bool? continuousImageTracking,
    int? imageTrackingUpdateIntervalMs,
    List<String>? trackingImagePaths,
  }) async {
    try {
      await _channel.invokeMethod<void>(
        'updateImageTrackingSettings',
        {
          'continuousImageTracking': continuousImageTracking,
          'imageTrackingUpdateIntervalMs': imageTrackingUpdateIntervalMs,
          'trackingImagePaths': trackingImagePaths,
        },
      );
    } catch (e) {
      print('Error caught: $e');
    }
  }

  /// Displays the error message in a snackbar of the parent widget.
  onError(String errorMessage) {
    ScaffoldMessenger.of(buildContext).showSnackBar(
      SnackBar(
        content: Text(errorMessage),
        action: SnackBarAction(
          label: 'HIDE',
          onPressed: ScaffoldMessenger.of(buildContext).hideCurrentSnackBar,
        ),
      ),
    );
  }

  /// Disposes the AR view and disconnects the platform handlers.
  dispose() async {
    try {
      await _channel.invokeMethod<void>('dispose');
    } catch (e) {
      print(e);
    }
  }

  /// Returns an ImageProvider containing a screenshot of the current AR scene.
  Future<ImageProvider> snapshot() async {
    final result = await _channel.invokeMethod<Uint8List>('snapshot');
    return MemoryImage(result!);
  }
}
