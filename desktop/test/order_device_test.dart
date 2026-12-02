import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/models/gallery.dart';
import 'package:fotobook_desktop/models/order.dart';
import 'package:fotobook_desktop/services/order_service.dart';

void main() {
  Order order({String? deviceName, int? webGalleryId}) => Order.fromJson({
        'order_id': 1,
        'gallery_id': webGalleryId,
        'local_gallery_id': 7,
        'device_name': deviceName,
        'gallery_name': 'Wedding 2024',
        'selected_pictures': [
          {'filename': 'IMG_001.jpg'},
        ],
      });

  Gallery gallery({int? webGalleryId}) => Gallery(
        id: 7,
        userId: 1,
        name: 'Wedding 2024',
        folderPath: '/photos/wedding',
        pictureCount: 1,
        webGalleryId: webGalleryId,
        createdAt: DateTime(2026),
        updatedAt: DateTime(2026),
      );

  group('Order.fromJson', () {
    test('reads the device name and the web gallery id', () {
      final parsed = order(deviceName: 'studio-pc', webGalleryId: 42);
      expect(parsed.deviceName, 'studio-pc');
      expect(parsed.webGalleryId, 42);
      expect(parsed.toJson()['device_name'], 'studio-pc');
    });

    test('an export made before device names existed has none', () {
      expect(order().deviceName, isNull);
      expect(order(deviceName: '  ').deviceName, isNull);
    });
  });

  group('isOrderForGallery', () {
    test('another computer can reuse the same local id for a different gallery', () {
      expect(isOrderForGallery(order(webGalleryId: 42), gallery(webGalleryId: 99)), isFalse);
    });

    test('same web gallery, or one side unknown, is accepted', () {
      expect(isOrderForGallery(order(webGalleryId: 42), gallery(webGalleryId: 42)), isTrue);
      expect(isOrderForGallery(order(), gallery(webGalleryId: 42)), isTrue);
      expect(isOrderForGallery(order(webGalleryId: 42), gallery()), isTrue);
    });
  });

  group('missingGalleryMessage', () {
    test('points to the other computer the gallery was uploaded from', () {
      final message = missingGalleryMessage(order(deviceName: 'studio-pc'), 'laptop');
      expect(message, contains('"studio-pc"'));
      expect(message, contains('"laptop"'));
      expect(message, contains('not on this computer'));
    });

    test('same computer: the gallery was removed from the app', () {
      final message = missingGalleryMessage(order(deviceName: 'Studio-PC'), 'studio-pc');
      expect(message, contains('uploaded from this computer'));
      expect(message, contains('Import'));
    });

    test('old export without a device name keeps the general hint', () {
      expect(missingGalleryMessage(order(), 'laptop'), contains('Gallery not found on this computer'));
    });
  });
}
