import 'dart:io';
import 'package:flutter/foundation.dart';
import 'upload_tracker.dart';

import '../models/user.dart';
import '../models/gallery.dart';
import '../models/order.dart';
import '../models/remote_gallery.dart';
import '../services/api_service.dart';
import '../services/auth_service.dart';
import '../services/backend_url.dart';
import '../services/gallery_service.dart';
import '../services/order_service.dart';

class AppState extends ChangeNotifier {
  final AuthService _authService;
  final GalleryService _galleryService;
  final OrderService _orderService;
  final ApiService _apiService;
  final BackendUrlStore _backendUrlStore;

  bool _choosingBackend = false;
  bool _isLoading = true;
  String? _error;
  String? _sessionMessage;
  List<Gallery> _galleries = [];
  List<RemoteGallery> _remoteGalleries = [];
  Gallery? _selectedGallery;
  Order? _currentOrder;
  List<MatchedFile>? _matchedFiles;

  /// Running gallery uploads (kept here, not in a screen, so they survive navigation).
  late final UploadTracker uploads = UploadTracker(notifyListeners);

  AppState({
    required AuthService authService,
    required GalleryService galleryService,
    required OrderService orderService,
    required ApiService apiService,
    required BackendUrlStore backendUrlStore,
  })  : _authService = authService,
        _galleryService = galleryService,
        _orderService = orderService,
        _apiService = apiService,
        _backendUrlStore = backendUrlStore;

  // Getters
  bool get isLoading => _isLoading;
  bool get isAuthenticated => _authService.isAuthenticated;
  User? get currentUser => _authService.currentUser;
  String? get error => _error;

  /// Why the user was sent back to the login screen; null after a normal logout or a successful login.
  String? get sessionMessage => _sessionMessage;
  List<Gallery> get galleries => _galleries;

  /// Galleries on the server that are not in this app (uploaded from another computer).
  List<RemoteGallery> get remoteGalleries => _remoteGalleries;
  Gallery? get selectedGallery => _selectedGallery;
  Order? get currentOrder => _currentOrder;
  List<MatchedFile>? get matchedFiles => _matchedFiles;

  // Backend (server) selection
  String? get backendUrl => _apiService.baseUrl;
  bool get needsBackend => backendUrl == null || _choosingBackend;

  /// Load the backend the user chose on an earlier run. Call once at startup, before [restoreSession].
  Future<void> loadBackend() async {
    try {
      _apiService.baseUrl = await _backendUrlStore.load();
    } catch (e) {
      debugPrint('Could not read the saved server address: $e');
    }
  }

  /// Use the server the user typed. Throws an [Exception] with a readable message when the
  /// address is not valid or no Fotobook server answers there.
  Future<void> connectToBackend(String input) async {
    final url = normalizeBackendUrl(input);
    if (url == null) {
      throw Exception('Enter a server address like local.fotobook.com/api');
    }

    bool reachable;
    try {
      reachable = await _apiService.isFotobookApi(url);
    } catch (e) {
      debugPrint('Server check failed for $url: $e');
      throw Exception('Could not reach $url. Check the address and your connection.');
    }
    if (!reachable) {
      throw Exception('No Fotobook server answered at $url.');
    }

    _apiService.baseUrl = url;
    _choosingBackend = false;
    try {
      await _backendUrlStore.save(url);
    } catch (e) {
      debugPrint('Could not save the server address (it will be asked again next start): $e');
    }
    notifyListeners();
  }

  /// Show the server screen again (from the login screen).
  void chooseBackend() {
    _choosingBackend = true;
    notifyListeners();
  }

  void cancelChoosingBackend() {
    _choosingBackend = false;
    notifyListeners();
  }

  // Auth actions
  Future<void> restoreSession() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      await _authService.restoreSession();
      if (isAuthenticated) {
        await loadGalleries();
      }
    } catch (e) {
      _error = e.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> login(String email, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      await _authService.login(email, password);
      _sessionMessage = null;
      await loadGalleries();
    } catch (e) {
      _error = e.toString();
      rethrow;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// The server rejected the saved token: show the login screen with an explanation.
  /// Local galleries are kept; they are listed again after the next login.
  void expireSession() {
    assert(sessionExpiredMessage.isNotEmpty);
    _sessionMessage = sessionExpiredMessage;
    _remoteGalleries = [];
    _selectedGallery = null;
    _currentOrder = null;
    _matchedFiles = null;
    _authService.expireSession().catchError((Object e) {
      debugPrint('Could not clear the saved login: $e');
    });
    notifyListeners();
  }

  Future<void> logout() async {
    _isLoading = true;
    notifyListeners();

    try {
      await _authService.logout();
      _galleries = [];
      _remoteGalleries = [];
      _selectedGallery = null;
      _currentOrder = null;
      _matchedFiles = null;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Refresh subscription status from server.
  /// Call this before checking limits to get accurate usage counts.
  Future<void> refreshSubscriptionStatus() async {
    await _authService.refreshSubscriptionStatus();
    notifyListeners();
  }

  // Gallery actions
  Future<void> loadGalleries() async {
    if (currentUser == null) return;

    try {
      // Sync with server first (removes locally deleted galleries)
      _remoteGalleries = await syncGalleries();
      // The sync can find out that the saved login is no longer valid (see [expireSession]).
      if (currentUser == null) return;

      // Then load local galleries
      _galleries = await _galleryService.getGalleriesForUser(currentUser!.id);
      notifyListeners();
    } catch (e) {
      _error = e.toString();
      notifyListeners();
    }
  }

  /// Sync local galleries with the web server: removes local galleries that were deleted on the server
  /// and returns the server's galleries that are not in this app.
  Future<List<RemoteGallery>> syncGalleries() async {
    final user = currentUser;
    if (user == null) return [];

    return _galleryService.syncGalleries(user.id);
  }

  Future<void> selectGallery(int galleryId) async {
    try {
      _selectedGallery = await _galleryService.getGalleryWithPictures(galleryId);
      notifyListeners();
    } catch (e) {
      _error = e.toString();
      notifyListeners();
    }
  }

  void clearSelectedGallery() {
    _selectedGallery = null;
    notifyListeners();
  }

  Future<Gallery> importGallery({
    required String name,
    required String folderPath,
    required List<dynamic> images,
    void Function(int current, int total)? onProgress,
  }) async {
    if (currentUser == null) {
      throw Exception('Not authenticated');
    }

    final gallery = await _galleryService.importGallery(
      userId: currentUser!.id,
      name: name,
      folderPath: folderPath,
      images: images.cast(),
      onProgress: onProgress,
    );

    await loadGalleries();
    return gallery;
  }

  /// Uploads the gallery. It keeps running when the user leaves the gallery screen; progress and a failure
  /// reason are read from [uploads]. Returns true when the gallery was uploaded.
  Future<bool> submitGallery(int galleryId) {
    return uploads.run(galleryId, (report) async {
      final gallery = await _galleryService.submitGallery(galleryId, onProgress: report);

      await loadGalleries();

      if (_selectedGallery?.id == galleryId) {
        _selectedGallery = gallery;
        notifyListeners();
      }
    });
  }

  Future<void> deleteGallery(int galleryId) async {
    await _galleryService.deleteGallery(galleryId);

    if (_selectedGallery?.id == galleryId) {
      _selectedGallery = null;
    }

    await loadGalleries();
  }

  Future<void> addPicturesToGallery({
    required int galleryId,
    required List<File> images,
    void Function(int current, int total)? onProgress,
  }) async {
    final gallery = await _galleryService.addPicturesToGallery(
      galleryId: galleryId,
      images: images,
      onProgress: onProgress,
    );

    if (_selectedGallery?.id == galleryId) {
      _selectedGallery = gallery;
      notifyListeners();
    }

    await loadGalleries();
  }

  Future<void> removePictureFromGallery({
    required int galleryId,
    required int pictureId,
  }) async {
    final gallery = await _galleryService.removePictureFromGallery(
      galleryId: galleryId,
      pictureId: pictureId,
    );

    if (_selectedGallery?.id == galleryId) {
      _selectedGallery = gallery;
      notifyListeners();
    }

    await loadGalleries();
  }

  // Order actions
  Future<void> loadOrderFromJson(String jsonPath) async {
    try {
      _currentOrder = await _orderService.loadOrderFromJson(jsonPath);
      _matchedFiles = null;
      notifyListeners();
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      rethrow;
    }
  }

  Future<Gallery?> findMatchingGallery() async {
    if (_currentOrder == null || currentUser == null) return null;

    try {
      final gallery = await _orderService.findMatchingGallery(
        _currentOrder!,
        currentUser!.id,
      );
      return gallery;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return null;
    }
  }

  Future<void> matchOrderToGallery(Gallery gallery) async {
    if (_currentOrder == null) return;

    try {
      _matchedFiles = await _orderService.matchOrderToGallery(
        _currentOrder!,
        gallery,
      );
      notifyListeners();
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      rethrow;
    }
  }

  Future<String> createOrderZip({
    required String outputPath,
    void Function(int current, int total)? onProgress,
  }) async {
    if (_currentOrder == null || _matchedFiles == null) {
      throw Exception('No order or matched files');
    }

    final zipFile = await _orderService.createZipFromOrder(
      order: _currentOrder!,
      matchedFiles: _matchedFiles!,
      outputPath: outputPath,
      onProgress: onProgress,
    );

    return zipFile.path;
  }

  void clearOrder() {
    _currentOrder = null;
    _matchedFiles = null;
    notifyListeners();
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
