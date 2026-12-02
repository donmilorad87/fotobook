import 'dart:io';

/// Turns what a user typed ("local.fotobook.com/api", "http://host/api/", "host") into the API base URL,
/// e.g. "https://local.fotobook.com/api". Returns null when the input is not a usable web address.
String? normalizeBackendUrl(String input) {
  final trimmed = input.trim();
  if (trimmed.isEmpty || trimmed.contains(RegExp(r'\s'))) return null;

  final uri = Uri.tryParse(trimmed.contains('://') ? trimmed : 'https://$trimmed');
  if (uri == null || uri.host.isEmpty || uri.userInfo.isNotEmpty) return null;
  if (uri.scheme != 'http' && uri.scheme != 'https') return null;

  final segments = uri.pathSegments.where((segment) => segment.isNotEmpty).toList();
  if (segments.isEmpty || segments.last != 'api') segments.add('api');

  return Uri(
    scheme: uri.scheme,
    host: uri.host,
    port: uri.hasPort ? uri.port : null,
    pathSegments: segments,
  ).toString();
}

/// Public link of a gallery on the server whose API address is [apiUrl] (as [normalizeBackendUrl] returns it):
/// the same address without the trailing /api.
String galleryPublicUrl(String apiUrl, String slug) {
  assert(apiUrl.endsWith('/api'));
  assert(slug.isNotEmpty);
  final siteUrl = apiUrl.endsWith('/api') ? apiUrl.substring(0, apiUrl.length - '/api'.length) : apiUrl;
  return '$siteUrl/gallery/${Uri.encodeComponent(slug)}';
}

/// Remembers the chosen backend between app starts. Kept in its own file, outside the database,
/// because logging out clears the database and the backend choice must survive that.
class BackendUrlStore {
  final File _file;

  BackendUrlStore(this._file);

  /// Store in the same per-user folder as the database.
  factory BackendUrlStore.inFolder(String folder) => BackendUrlStore(File('$folder/backend_url.txt'));

  Future<String?> load() async {
    if (!await _file.exists()) return null;
    return normalizeBackendUrl(await _file.readAsString());
  }

  Future<void> save(String url) async {
    await _file.parent.create(recursive: true);
    await _file.writeAsString(url);
  }
}
