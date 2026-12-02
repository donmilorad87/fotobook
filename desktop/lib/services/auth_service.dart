import '../database/database_service.dart';
import '../models/user.dart';
import 'api_service.dart';

class AuthService {
  final DatabaseService _databaseService;
  final ApiService _apiService;

  User? _currentUser;

  AuthService({
    required DatabaseService databaseService,
    required ApiService apiService,
  })  : _databaseService = databaseService,
        _apiService = apiService;

  User? get currentUser => _currentUser;
  bool get isAuthenticated => _currentUser != null;

  Future<User?> restoreSession() async {
    final user = await _databaseService.users.getCurrentUser();
    // An empty token is a session the server ended (see [expireSession]).
    if (user != null && user.token.isNotEmpty) {
      _currentUser = user;
      _apiService.setToken(user.token);
    }
    return _currentUser;
  }

  /// The server no longer accepts the token: forget the login but keep the local galleries
  /// (unlike [logout]). The user row stays, with an empty token, so nothing that hangs on it is removed.
  Future<void> expireSession() async {
    final user = _currentUser;
    _currentUser = null;
    _apiService.setToken(null);
    if (user != null) {
      await _databaseService.users.updateToken(user.id, '');
    }
  }

  Future<User> login(String email, String password) async {
    final response = await _apiService.login(email, password);

    // Use new factory that handles subscription data
    final user = User.fromLoginResponse(response);

    // Save user to local database
    await _databaseService.users.saveUser(user);

    // Set token for API service
    _apiService.setToken(user.token);

    _currentUser = user;
    return user;
  }

  Future<void> logout() async {
    // Clear local data
    await _databaseService.clearAll();

    // Clear token from API service
    _apiService.setToken(null);

    _currentUser = null;
  }

  Future<void> updateToken(String newToken) async {
    if (_currentUser == null) return;

    await _databaseService.users.updateToken(_currentUser!.id, newToken);
    _apiService.setToken(newToken);

    _currentUser = _currentUser!.copyWith(
      token: newToken,
      updatedAt: DateTime.now(),
    );
  }

  /// Refresh subscription status from server.
  /// Updates local user with current limits and usage.
  Future<void> refreshSubscriptionStatus() async {
    if (_currentUser == null) return;

    try {
      final response = await _apiService.getSubscriptionStatus();

      final subscription = response['subscription'] as Map<String, dynamic>;
      final limits = response['limits'] as Map<String, dynamic>;
      final usage = response['usage'] as Map<String, dynamic>;

      _currentUser = _currentUser!.withSubscriptionStatus(
        subscriptionTier: subscription['tier'] as String? ?? 'free',
        hasActiveSubscription: subscription['is_active'] as bool? ?? false,
        subscriptionEndsAt: subscription['ends_at'] != null
            ? DateTime.parse(subscription['ends_at'] as String)
            : null,
        maxGalleries: limits['max_galleries'] as int?,
        maxPicturesPerGallery: limits['max_pictures_per_gallery'] as int?,
        galleryCount: usage['gallery_count'] as int? ?? 0,
        remainingGalleries: usage['remaining_galleries'] as int?,
      );

      // Save updated user to local database
      await _databaseService.users.saveUser(_currentUser!);
    } catch (e) {
      // Silently fail - use cached data
      // This allows offline functionality
    }
  }
}
