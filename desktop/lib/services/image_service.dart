import 'dart:io';
import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:flutter/foundation.dart';
import 'package:image/image.dart' as img;
import 'package:path/path.dart' as path;

class ImageInfo {
  final int width;
  final int height;
  final int fileSize;

  ImageInfo({
    required this.width,
    required this.height,
    required this.fileSize,
  });
}

class ImageService {
  static const int _maxWidth = 800; // longer side at most 800px: these are previews, never the originals
  static const int _maxHeight = 800;
  static const int _quality = 60;

  Future<ImageInfo> getImageInfo(File file) async {
    final bytes = await file.readAsBytes();
    final codec = await ui.instantiateImageCodec(bytes);
    final frame = await codec.getNextFrame();
    final image = frame.image;

    return ImageInfo(
      width: image.width,
      height: image.height,
      fileSize: bytes.length,
    );
  }

  Future<File> compressImage(File sourceFile, String outputDir) async {
    final bytes = await sourceFile.readAsBytes();
    final codec = await ui.instantiateImageCodec(bytes);
    final frame = await codec.getNextFrame();
    final image = frame.image;

    int targetWidth = image.width;
    int targetHeight = image.height;

    // Calculate new dimensions maintaining aspect ratio
    if (targetWidth > _maxWidth || targetHeight > _maxHeight) {
      final widthRatio = _maxWidth / targetWidth;
      final heightRatio = _maxHeight / targetHeight;
      final ratio = widthRatio < heightRatio ? widthRatio : heightRatio;

      targetWidth = (targetWidth * ratio).round();
      targetHeight = (targetHeight * ratio).round();
    }

    // If image is already small enough, just copy it
    if (targetWidth == image.width && targetHeight == image.height) {
      final outputPath = path.join(outputDir, path.basename(sourceFile.path));
      final outputFile = File(outputPath);
      await outputFile.writeAsBytes(bytes);
      return outputFile;
    }

    final compressedBytes = await _compressImageBytes(bytes, targetWidth, targetHeight);

    final fileName = path.basename(sourceFile.path);
    final outputPath = path.join(outputDir, fileName);
    final outputFile = File(outputPath);
    await outputFile.writeAsBytes(compressedBytes);

    return outputFile;
  }

  Future<Uint8List> _compressImageBytes(
    Uint8List bytes,
    int targetWidth,
    int targetHeight,
  ) async {
    // Decode the image
    final codec = await ui.instantiateImageCodec(
      bytes,
      targetWidth: targetWidth,
      targetHeight: targetHeight,
    );
    final frame = await codec.getNextFrame();
    final image = frame.image;

    final rgba = await image.toByteData(format: ui.ImageByteFormat.rawRgba);
    final width = image.width;
    final height = image.height;
    image.dispose(); // free the decoded pixels now: several pictures are processed at once
    if (rgba == null) {
      throw Exception('Failed to read image pixels');
    }

    // Encoded in a background isolate so the window stays responsive.
    return compute(_encodeJpeg, (rgba.buffer, width, height));
  }

  Future<Directory> createTempCompressedDir(String galleryName) async {
    final tempDir = Directory.systemTemp;
    final compressedDir = Directory(
      path.join(tempDir.path, 'fotobook_compressed_${DateTime.now().millisecondsSinceEpoch}'),
    );
    await compressedDir.create(recursive: true);
    return compressedDir;
  }

  Future<void> cleanupTempDir(Directory dir) async {
    if (await dir.exists()) {
      await dir.delete(recursive: true);
    }
  }
}

/// JPEG (a photo is several times smaller than as PNG, so it uploads that much faster).
Uint8List _encodeJpeg((ByteBuffer, int, int) pixels) {
  final (rgba, width, height) = pixels;
  assert(width > 0 && height > 0);
  assert(rgba.lengthInBytes == width * height * 4);
  final image = img.Image.fromBytes(width: width, height: height, bytes: rgba, numChannels: 4);
  return img.encodeJpg(image, quality: ImageService._quality);
}
