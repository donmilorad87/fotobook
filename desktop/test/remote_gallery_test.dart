import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/models/remote_gallery.dart';

void main() {
  Map<String, dynamic> web(int id, {String? deviceName, int pictures = 3}) => {
        'id': id,
        'name': 'Gallery $id',
        'slug': 'gallery-$id',
        'device_name': deviceName,
        'picture_count': pictures,
        'created_at': '2026-12-02T10:00:00+00:00',
      };

  group('galleriesNotOnThisDevice', () {
    test('keeps only server galleries without a local copy', () {
      final remote = galleriesNotOnThisDevice([web(1), web(2, deviceName: 'studio-pc'), web(3)], {1, 3});

      expect(remote.map((g) => g.webGalleryId), [2]);
      expect(remote.single.name, 'Gallery 2');
      expect(remote.single.slug, 'gallery-2');
      expect(remote.single.deviceName, 'studio-pc');
      expect(remote.single.pictureCount, 3);
    });

    test('nothing on the server, or everything local, gives an empty list', () {
      expect(galleriesNotOnThisDevice([], {1}), isEmpty);
      expect(galleriesNotOnThisDevice([web(1)], {1}), isEmpty);
    });

    test('a server answer without the newer fields still works', () {
      final remote = galleriesNotOnThisDevice([
        {'id': 5, 'name': 'Old', 'slug': 'old'},
      ], {});

      expect(remote.single.deviceName, isNull);
      expect(remote.single.pictureCount, 0);
    });
  });

  group('label and info', () {
    RemoteGallery gallery(String? deviceName) => galleriesNotOnThisDevice([web(1, deviceName: deviceName)], {}).single;

    test('another computer is named', () {
      expect(gallery('studio-pc').label('laptop'), 'Uploaded from "studio-pc"');
      expect(gallery('studio-pc').info('laptop'), contains('not uploaded from this computer ("laptop")'));
      expect(gallery('studio-pc').info('laptop'), contains('"studio-pc"'));
    });

    test('unknown computer (uploaded before device names were saved)', () {
      expect(gallery(null).label('laptop'), 'Not on this computer');
      expect(gallery(' ').label('laptop'), 'Not on this computer');
      expect(gallery(null).info('laptop'), contains('not in the app on this computer'));
    });

    test('this computer, but the gallery is no longer in the app', () {
      expect(gallery('Laptop').label('laptop'), 'Not in the app');
      expect(gallery('Laptop').info('laptop'), contains('Import its folder again'));
    });
  });
}
