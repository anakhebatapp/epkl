import 'dart:io';
import 'package:camera/camera.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:path_provider/path_provider.dart';

class CameraService {
  CameraController? _controller;
  List<CameraDescription> _cameras = [];

  Future<void> initialize() async {
    _cameras = await availableCameras();
    
    // Find front camera
    CameraDescription? frontCamera;
    for (var camera in _cameras) {
      if (camera.lensDirection == CameraLensDirection.front) {
        frontCamera = camera;
        break;
      }
    }

    if (frontCamera == null) {
      throw Exception('Front camera not found');
    }

    _controller = CameraController(
      frontCamera,
      ResolutionPreset.medium,
      enableAudio: false,
    );

    await _controller!.initialize();
  }

  CameraController? get controller => _controller;

  Future<File?> takePhotoAndCompress() async {
    if (_controller == null || !_controller!.value.isInitialized) {
      return null;
    }

    final XFile photo = await _controller!.takePicture();
    
    // Compress
    final dir = await getTemporaryDirectory();
    final targetPath = '${dir.absolute.path}/temp_${DateTime.now().millisecondsSinceEpoch}.webp';

    final result = await FlutterImageCompress.compressAndGetFile(
      photo.path, 
      targetPath,
      quality: 70,
      format: CompressFormat.webp,
      minWidth: 640,
      minHeight: 480,
    );

    if (result != null) {
      return File(result.path);
    }
    return File(photo.path); // Fallback to uncompressed if compress fails
  }

  Future<void> disposeCamera() async {
    final ctrl = _controller;
    _controller = null;
    if (ctrl != null && ctrl.value.isInitialized) {
      try {
        await ctrl.dispose();
      } catch (_) {
        // Ignore errors during disposal
      }
    }
  }

  void dispose() {
    final ctrl = _controller;
    _controller = null;
    try {
      ctrl?.dispose();
    } catch (_) {}
  }
}
