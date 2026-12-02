import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import 'package:http/io_client.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final String? errorCode;

  ApiException(this.message, {this.statusCode, this.errorCode});

  @override
  String toString() => 'ApiException: $message (status: $statusCode)';
}

/// Exception for when Google OAuth tokens have expired.
/// User needs to reconnect their Google account on the web dashboard.
class GoogleTokenExpiredException implements Exception {
  final String message;

  GoogleTokenExpiredException([this.message = 'Google connection expired. Please reconnect your Google account on the web dashboard.']);

  @override
  String toString() => message;
}

/// Shown when the server no longer accepts the saved login.
const String sessionExpiredMessage =
    'Your login is no longer valid on this server (for example, you logged in on another computer). Please log in again.';

class ApiService {
  /// API base URL of the chosen backend, e.g. "https://local.fotobook.com/api". Null until the user connects.
  String? baseUrl;

  String get _baseUrl {
    final url = baseUrl;
    if (url == null) {
      throw ApiException('No server selected. Enter your server address first.');
    }
    return url;
  }

  late final http.Client _client;
  String? _token;

  /// Called once when the server rejects the saved token (401 on a request that carried one).
  void Function()? onUnauthorized;

  /// [client] replaces the real HTTP client in tests.
  ApiService({http.Client? client}) {
    if (client != null) {
      _client = client;
      return;
    }
    // Create HTTP client that accepts self-signed certificates (for development)
    // Also set a reasonable timeout to avoid hanging on unreachable servers
    final httpClient = HttpClient();
    httpClient.badCertificateCallback = (cert, host, port) => true;
    httpClient.connectionTimeout = const Duration(seconds: 10);
    _client = IOClient(httpClient);
  }

  void setToken(String? token) {
    _token = token;
  }

  Map<String, String> get _headers {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };

    if (_token != null) {
      headers['Authorization'] = 'Bearer $_token';
    }

    return headers;
  }

  /// Whether a Fotobook API answers at [url]: its login endpoint rejects an empty login with 422.
  Future<bool> isFotobookApi(String url) async {
    final response = await _client
        .post(Uri.parse('$url/auth/login'), headers: _headers, body: '{}')
        .timeout(const Duration(seconds: 15));

    return response.statusCode == 422;
  }

  Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await _client.post(
      Uri.parse('$_baseUrl/auth/login'),
      headers: _headers,
      body: jsonEncode({
        'email': email,
        'password': password,
      }),
    );

    return _handleResponse(response);
  }

  /// Create a new gallery (without images).
  /// Returns gallery_id and folder_id for subsequent image uploads.
  /// [localGalleryId] is the local database ID for automatic order matching.
  Future<Map<String, dynamic>> createGallery({
    required String name,
    required int totalImages,
    int? localGalleryId,
  }) async {
    final body = <String, dynamic>{
      'name': name,
      'total_images': totalImages,
      // Travels into the order export, so another computer can say where the original pictures are.
      'device_name': Platform.localHostname,
    };

    if (localGalleryId != null) {
      body['local_gallery_id'] = localGalleryId;
    }

    final response = await _client.post(
      Uri.parse('$_baseUrl/galleries'),
      headers: _headers,
      body: jsonEncode(body),
    );

    return _handleResponse(response);
  }

  /// Upload a single image to an existing gallery.
  /// Returns progress information (uploaded count, total, completed flag).
  Future<Map<String, dynamic>> uploadGalleryImage({
    required int galleryId,
    required File image,
    required int totalImages,
    required int imageIndex,
  }) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('$_baseUrl/galleries/$galleryId/images'),
    );

    request.headers.addAll({
      'Accept': 'application/json',
      if (_token != null) 'Authorization': 'Bearer $_token',
    });

    request.fields['total_images'] = totalImages.toString();
    request.fields['image_index'] = imageIndex.toString();

    request.files.add(
      await http.MultipartFile.fromPath(
        'image',
        image.path,
        filename: image.path.split(Platform.pathSeparator).last,
      ),
    );

    final streamedResponse = await _client.send(request);
    final response = await http.Response.fromStream(streamedResponse);

    return _handleResponse(response);
  }

  /// Finalize gallery upload and get full gallery info.
  Future<Map<String, dynamic>> finalizeGallery(int galleryId) async {
    final response = await _client.post(
      Uri.parse('$_baseUrl/galleries/$galleryId/finalize'),
      headers: _headers,
    );

    return _handleResponse(response);
  }

  /// Upload gallery with progress callback.
  /// [onProgress] is called after each image upload with (uploaded, total).
  /// [localGalleryId] is the local database ID for automatic order matching.
  Future<Map<String, dynamic>> uploadGalleryWithProgress({
    required String name,
    required List<File> images,
    required void Function(int uploaded, int total) onProgress,
    int? localGalleryId,
  }) async {
    final totalImages = images.length;

    // Step 1: Create gallery with local ID for order matching
    final createResult = await createGallery(
      name: name,
      totalImages: totalImages,
      localGalleryId: localGalleryId,
    );

    final galleryId = createResult['gallery_id'] as int;

    // Step 2: Upload the images, several at a time (image_index keeps their order on the server)
    var uploaded = 0;
    await runPooled(totalImages, parallelUploads, (i) async {
      await uploadGalleryImage(
        galleryId: galleryId,
        image: images[i],
        totalImages: totalImages,
        imageIndex: i,
      );
      onProgress(++uploaded, totalImages);
    });

    // Step 3: Finalize and return gallery info
    return await finalizeGallery(galleryId);
  }

  Future<List<Map<String, dynamic>>> getOrders() async {
    final response = await _client.get(
      Uri.parse('$_baseUrl/orders'),
      headers: _headers,
    );

    final data = _handleResponse(response);
    return (data['orders'] as List<dynamic>)
        .map((o) => o as Map<String, dynamic>)
        .toList();
  }

  /// Get all galleries from the web server.
  /// Used to sync local galleries with the server.
  Future<List<Map<String, dynamic>>> getGalleries() async {
    final response = await _client.get(
      Uri.parse('$_baseUrl/galleries'),
      headers: _headers,
    );

    final data = _handleResponse(response);
    return (data['galleries'] as List<dynamic>)
        .map((g) => g as Map<String, dynamic>)
        .toList();
  }

  /// Get current subscription status from server.
  /// Used to refresh limits and usage counts.
  Future<Map<String, dynamic>> getSubscriptionStatus() async {
    final response = await _client.get(
      Uri.parse('$_baseUrl/subscription'),
      headers: _headers,
    );

    return _handleResponse(response);
  }

  Map<String, dynamic> _handleResponse(http.Response response) {
    final body = response.body.isNotEmpty ? jsonDecode(response.body) : <String, dynamic>{};

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return body as Map<String, dynamic>;
    }

    final errorCode = body['error'] as String?;
    final message = body['message'] ?? body['error'] ?? 'Unknown error';

    // The token is dropped first, so parallel requests that fail the same way do not report it again.
    if (response.statusCode == 401 && _token != null) {
      _token = null;
      onUnauthorized?.call();
      throw ApiException(sessionExpiredMessage, statusCode: 401, errorCode: errorCode);
    }

    // Check for Google token expired error
    if (errorCode == 'google_token_expired' ||
        (message is String && message.contains('invalid_grant'))) {
      throw GoogleTokenExpiredException(
        'Your Google connection has expired. Please reconnect your Google account at fotobook.com/profile'
      );
    }

    throw ApiException(message as String, statusCode: response.statusCode, errorCode: errorCode);
  }
}

/// How many pictures are uploaded at the same time: a batch of 10 is always in flight until none are left.
const int parallelUploads = 10;

/// How many pictures are compressed at the same time (each one is held decoded in memory, so fewer than uploads).
const int parallelCompressions = 4;

/// Runs task(0) … task(count - 1), at most [concurrency] at the same time.
/// The first failure fails the run; tasks already running finish, no new one starts.
Future<void> runPooled(int count, int concurrency, Future<void> Function(int index) task) async {
  assert(count >= 0);
  assert(concurrency > 0);
  var next = 0;
  var failed = false;

  Future<void> worker() async {
    while (!failed && next < count) {
      final index = next++;
      try {
        await task(index);
      } catch (_) {
        failed = true;
        rethrow;
      }
    }
  }

  await Future.wait(List.generate(concurrency, (_) => worker()), eagerError: true);
}
