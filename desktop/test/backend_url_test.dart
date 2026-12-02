import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/services/backend_url.dart';

void main() {
  group('normalizeBackendUrl', () {
    const expected = 'https://local.fotobook.com/api';

    test('accepts the address with or without protocol and trailing slash', () {
      expect(normalizeBackendUrl('local.fotobook.com/api'), expected);
      expect(normalizeBackendUrl('local.fotobook.com/api/'), expected);
      expect(normalizeBackendUrl('https://local.fotobook.com/api'), expected);
      expect(normalizeBackendUrl('  HTTPS://Local.Fotobook.com/api//  '), expected);
    });

    test('keeps http when the user typed it', () {
      expect(normalizeBackendUrl('http://local.fotobook.com/api/'), 'http://local.fotobook.com/api');
    });

    test('adds /api when it is missing', () {
      expect(normalizeBackendUrl('local.fotobook.com'), expected);
      expect(normalizeBackendUrl('https://local.fotobook.com/'), expected);
      expect(normalizeBackendUrl('example.com/fotobook'), 'https://example.com/fotobook/api');
    });

    test('keeps a port and drops query and fragment', () {
      expect(normalizeBackendUrl('192.168.0.109:8443/api?x=1#top'), 'https://192.168.0.109:8443/api');
    });

    test('rejects input that is not a web address', () {
      for (final input in ['', '   ', 'ftp://local.fotobook.com/api', 'https://', 'local fotobook.com', 'user:pass@host.com/api', '/api']) {
        expect(normalizeBackendUrl(input), isNull, reason: input);
      }
    });
  });

  group('galleryPublicUrl', () {
    test('is the server address without /api', () {
      expect(galleryPublicUrl('https://local.fotobook.com/api', 'wedding-M6bJfm5u'), 'https://local.fotobook.com/gallery/wedding-M6bJfm5u');
      expect(galleryPublicUrl('http://localhost:8000/api', 'a-b'), 'http://localhost:8000/gallery/a-b');
      expect(galleryPublicUrl('https://example.com/fotobook/api', 'a-b'), 'https://example.com/fotobook/gallery/a-b');
    });
  });

  group('BackendUrlStore', () {
    late Directory dir;
    setUp(() => dir = Directory.systemTemp.createTempSync('fotobook_backend'));
    tearDown(() => dir.deleteSync(recursive: true));

    test('returns null before anything is saved, then the saved address', () async {
      final store = BackendUrlStore(File('${dir.path}/nested/backend_url.txt'));
      expect(await store.load(), isNull);

      await store.save('https://local.fotobook.com/api');
      expect(await store.load(), 'https://local.fotobook.com/api');
    });

    test('ignores a file with an unusable address', () async {
      final file = File('${dir.path}/backend_url.txt')..writeAsStringSync('not a url at all');
      expect(await BackendUrlStore(file).load(), isNull);
    });
  });
}
