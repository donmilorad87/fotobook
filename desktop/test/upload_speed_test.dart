import 'dart:io';
import 'dart:ui' as ui;

import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/services/api_service.dart';
import 'package:fotobook_desktop/services/image_service.dart';
import 'package:image/image.dart' as img;

void main() {
  group('runPooled', () {
    test('runs every task once, never more than the limit at the same time', () async {
      final seen = <int>[];
      var running = 0;
      var mostAtOnce = 0;

      await runPooled(10, 4, (index) async {
        running++;
        if (running > mostAtOnce) mostAtOnce = running;
        await Future<void>.delayed(const Duration(milliseconds: 5));
        seen.add(index);
        running--;
      });

      expect(seen..sort(), List.generate(10, (i) => i));
      expect(mostAtOnce, 4);
    });

    test('does nothing for zero tasks', () async {
      await runPooled(0, 4, (_) async => fail('must not be called'));
    });

    test('a failing task fails the whole run and no new task is started', () async {
      final started = <int>[];

      await expectLater(
        runPooled(20, 2, (index) async {
          started.add(index);
          await Future<void>.delayed(const Duration(milliseconds: 5));
          if (index == 1) throw StateError('upload failed');
        }),
        throwsStateError,
      );

      expect(started.length, lessThan(20));
    });
  });

  testWidgets('a large picture is resized so its longer side is 800px and written as JPEG under its own name', (tester) async {
    await tester.runAsync(() async {
      final dir = await Directory.systemTemp.createTemp('fotobook_test');
      addTearDown(() => dir.delete(recursive: true));
      final source = File('${dir.path}/IMG 001.jpg');
      await source.writeAsBytes(img.encodeJpg(img.Image(width: 3000, height: 2000)));
      final outDir = await Directory('${dir.path}/out').create();

      final result = await ImageService().compressImage(source, outDir.path);
      final bytes = await result.readAsBytes();
      final decoded = await (await ui.instantiateImageCodec(bytes)).getNextFrame();

      expect(result.path, '${outDir.path}/IMG 001.jpg');
      expect(bytes.sublist(0, 3), [0xFF, 0xD8, 0xFF], reason: 'JPEG signature');
      expect([decoded.image.width, decoded.image.height], [800, 533]);
    });
  });
}
