import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/models/user.dart';

void main() {
  User limitedUser() => User(
        id: 1,
        email: 'photographer@example.com',
        name: 'Photographer',
        token: 'token',
        subscriptionTier: 'paid',
        hasActiveSubscription: false,
        subscriptionEndsAt: DateTime(2026, 1, 1),
        maxGalleries: 10,
        maxPicturesPerGallery: 20,
        galleryCount: 10,
        remainingGalleries: 0,
        createdAt: DateTime(2025, 1, 1),
        updatedAt: DateTime(2025, 1, 1),
      );

  group('free plan limits', () {
    test('a user at the gallery limit cannot create another gallery', () {
      expect(limitedUser().canCreateGallery, isFalse);
    });

    test('a gallery over the picture limit cannot be imported', () {
      expect(limitedUser().canImportPictures(20), isTrue);
      expect(limitedUser().canImportPictures(21), isFalse);
    });

    test('no limits from the server means unlimited', () {
      final user = User.fromLoginResponse({
        'token': 'token',
        'user': {'id': 1, 'email': 'a@example.com', 'name': 'A'},
        'subscription': {
          'tier': 'free',
          'is_active': false,
          'limits': {'max_galleries': null, 'max_pictures_per_gallery': null},
          'gallery_count': 500,
          'remaining_galleries': null,
        },
      });

      expect(user.canCreateGallery, isTrue);
      expect(user.canImportPictures(100000), isTrue);
    });
  });

  group('withSubscriptionStatus', () {
    // The server sends null limits when payments are switched off (everything is free)
    // and for paid plans. A cached limit must not survive that.
    test('null limits from the server replace cached limits', () {
      final refreshed = limitedUser().withSubscriptionStatus(
        subscriptionTier: 'free',
        hasActiveSubscription: false,
        subscriptionEndsAt: null,
        maxGalleries: null,
        maxPicturesPerGallery: null,
        galleryCount: 10,
        remainingGalleries: null,
      );

      expect(refreshed.maxGalleries, isNull);
      expect(refreshed.maxPicturesPerGallery, isNull);
      expect(refreshed.remainingGalleries, isNull);
      expect(refreshed.subscriptionEndsAt, isNull);
      expect(refreshed.canCreateGallery, isTrue);
      expect(refreshed.canImportPictures(5000), isTrue);
    });

    test('limits from the server are applied and identity is kept', () {
      final refreshed = limitedUser().withSubscriptionStatus(
        subscriptionTier: 'free',
        hasActiveSubscription: false,
        subscriptionEndsAt: null,
        maxGalleries: 3,
        maxPicturesPerGallery: 5,
        galleryCount: 3,
        remainingGalleries: 0,
      );

      expect(refreshed.id, 1);
      expect(refreshed.email, 'photographer@example.com');
      expect(refreshed.token, 'token');
      expect(refreshed.maxGalleries, 3);
      expect(refreshed.canCreateGallery, isFalse);
      expect(refreshed.canImportPictures(6), isFalse);
    });

    test('null limits survive saving to the local database', () {
      final refreshed = limitedUser().withSubscriptionStatus(
        subscriptionTier: 'free',
        hasActiveSubscription: false,
        subscriptionEndsAt: null,
        maxGalleries: null,
        maxPicturesPerGallery: null,
        galleryCount: 10,
        remainingGalleries: null,
      );

      final restored = User.fromMap(refreshed.toMap());

      expect(restored.maxGalleries, isNull);
      expect(restored.canCreateGallery, isTrue);
    });
  });
}
