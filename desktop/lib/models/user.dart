class User {
  final int id;
  final String email;
  final String name;
  final String token;
  final String subscriptionTier;
  final bool hasActiveSubscription;
  final DateTime? subscriptionEndsAt;
  final int? maxGalleries;
  final int? maxPicturesPerGallery;
  final int galleryCount;
  final int? remainingGalleries;
  final DateTime createdAt;
  final DateTime updatedAt;

  User({
    required this.id,
    required this.email,
    required this.name,
    required this.token,
    this.subscriptionTier = 'free',
    this.hasActiveSubscription = false,
    this.subscriptionEndsAt,
    this.maxGalleries,
    this.maxPicturesPerGallery,
    this.galleryCount = 0,
    this.remainingGalleries,
    required this.createdAt,
    required this.updatedAt,
  });

  /// Create from API login response
  factory User.fromLoginResponse(Map<String, dynamic> json) {
    final user = json['user'] as Map<String, dynamic>;
    final subscription = json['subscription'] as Map<String, dynamic>?;
    final limits = subscription?['limits'] as Map<String, dynamic>?;

    return User(
      id: user['id'] as int,
      email: user['email'] as String,
      name: user['name'] as String,
      token: json['token'] as String,
      subscriptionTier: subscription?['tier'] as String? ?? 'free',
      hasActiveSubscription: subscription?['is_active'] as bool? ?? false,
      subscriptionEndsAt: subscription?['ends_at'] != null
          ? DateTime.parse(subscription!['ends_at'] as String)
          : null,
      maxGalleries: limits?['max_galleries'] as int?,
      maxPicturesPerGallery: limits?['max_pictures_per_gallery'] as int?,
      galleryCount: subscription?['gallery_count'] as int? ?? 0,
      remainingGalleries: subscription?['remaining_galleries'] as int?,
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
    );
  }

  /// Create from local database map
  factory User.fromMap(Map<String, dynamic> map) {
    return User(
      id: map['id'] as int,
      email: map['email'] as String,
      name: map['name'] as String,
      token: map['token'] as String? ?? '',
      subscriptionTier: map['subscription_tier'] as String? ?? 'free',
      hasActiveSubscription: (map['has_active_subscription'] as int? ?? 0) == 1,
      subscriptionEndsAt: map['subscription_ends_at'] != null
          ? DateTime.parse(map['subscription_ends_at'] as String)
          : null,
      maxGalleries: map['max_galleries'] as int?,
      maxPicturesPerGallery: map['max_pictures_per_gallery'] as int?,
      galleryCount: map['gallery_count'] as int? ?? 0,
      remainingGalleries: map['remaining_galleries'] as int?,
      createdAt: DateTime.parse(map['created_at'] as String),
      updatedAt: DateTime.parse(map['updated_at'] as String),
    );
  }

  /// Convert to map for local database storage
  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'email': email,
      'name': name,
      'token': token,
      'subscription_tier': subscriptionTier,
      'has_active_subscription': hasActiveSubscription ? 1 : 0,
      'subscription_ends_at': subscriptionEndsAt?.toIso8601String(),
      'max_galleries': maxGalleries,
      'max_pictures_per_gallery': maxPicturesPerGallery,
      'gallery_count': galleryCount,
      'remaining_galleries': remainingGalleries,
      'created_at': createdAt.toIso8601String(),
      'updated_at': updatedAt.toIso8601String(),
    };
  }

  /// Check if user can create another gallery (based on free tier limits)
  bool get canCreateGallery {
    if (hasActiveSubscription || maxGalleries == null) return true;
    return galleryCount < maxGalleries!;
  }

  /// Check if user can import a gallery with the given picture count
  bool canImportPictures(int pictureCount) {
    if (hasActiveSubscription || maxPicturesPerGallery == null) return true;
    return pictureCount <= maxPicturesPerGallery!;
  }

  /// Copy of this user with the subscription status the server just reported.
  ///
  /// Unlike [copyWith], null values are applied: a null limit means "unlimited"
  /// (paid plan, or payments switched off on the server), so it must replace a
  /// cached limit instead of keeping it.
  User withSubscriptionStatus({
    required String subscriptionTier,
    required bool hasActiveSubscription,
    required DateTime? subscriptionEndsAt,
    required int? maxGalleries,
    required int? maxPicturesPerGallery,
    required int galleryCount,
    required int? remainingGalleries,
  }) {
    return User(
      id: id,
      email: email,
      name: name,
      token: token,
      subscriptionTier: subscriptionTier,
      hasActiveSubscription: hasActiveSubscription,
      subscriptionEndsAt: subscriptionEndsAt,
      maxGalleries: maxGalleries,
      maxPicturesPerGallery: maxPicturesPerGallery,
      galleryCount: galleryCount,
      remainingGalleries: remainingGalleries,
      createdAt: createdAt,
      updatedAt: DateTime.now(),
    );
  }

  User copyWith({
    int? id,
    String? email,
    String? name,
    String? token,
    String? subscriptionTier,
    bool? hasActiveSubscription,
    DateTime? subscriptionEndsAt,
    int? maxGalleries,
    int? maxPicturesPerGallery,
    int? galleryCount,
    int? remainingGalleries,
    DateTime? createdAt,
    DateTime? updatedAt,
  }) {
    return User(
      id: id ?? this.id,
      email: email ?? this.email,
      name: name ?? this.name,
      token: token ?? this.token,
      subscriptionTier: subscriptionTier ?? this.subscriptionTier,
      hasActiveSubscription: hasActiveSubscription ?? this.hasActiveSubscription,
      subscriptionEndsAt: subscriptionEndsAt ?? this.subscriptionEndsAt,
      maxGalleries: maxGalleries ?? this.maxGalleries,
      maxPicturesPerGallery: maxPicturesPerGallery ?? this.maxPicturesPerGallery,
      galleryCount: galleryCount ?? this.galleryCount,
      remainingGalleries: remainingGalleries ?? this.remainingGalleries,
      createdAt: createdAt ?? this.createdAt,
      updatedAt: updatedAt ?? this.updatedAt,
    );
  }
}
