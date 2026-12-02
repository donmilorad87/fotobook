# Fotobook Desktop Application - Development Documentation

## Table of Contents

1. [Technology Stack](#technology-stack)
2. [Directory Structure](#directory-structure)
3. [Architecture Overview](#architecture-overview)
4. [Database Schema](#database-schema)
5. [Models](#models)
6. [Services](#services)
7. [State Management](#state-management)
8. [Screens](#screens)
9. [Widgets](#widgets)
10. [API Integration](#api-integration)
11. [File Operations](#file-operations)
12. [Image Processing](#image-processing)
13. [Build & Distribution](#build--distribution)
14. [Testing](#testing)

---

## Technology Stack

| Component | Technology | Version |
|-----------|------------|---------|
| **Framework** | Flutter | 3.24+ |
| **Language** | Dart | 3.x |
| **Database** | SQLite | via sqflite_ffi |
| **State** | Provider | 6.x |
| **HTTP** | http package | 1.2.x |
| **File Picker** | file_picker | 10.x |
| **Archive** | archive | 4.x |

### Dependencies (`pubspec.yaml`)

```yaml
dependencies:
  flutter:
    sdk: flutter

  # Database
  sqflite_common_ffi: ^2.3.3
  path: ^1.9.0

  # Network
  http: ^1.2.0

  # State Management
  provider: ^6.1.2

  # Storage
  flutter_secure_storage: ^10.0.0

  # File Operations
  file_picker: ^10.0.0
  desktop_drop: ^0.5.0

  # Image Processing
  flutter_image_compress: ^2.3.0

  # Archive Creation
  archive: ^4.0.0

  # Environment
  flutter_dotenv: ^5.2.1

dev_dependencies:
  flutter_test:
    sdk: flutter
  flutter_lints: ^5.0.0
  mockito: ^5.0.0
  build_runner: ^2.0.0
```

---

## Directory Structure

```
desktop/
├── lib/
│   ├── main.dart                     # Entry point, DI setup
│   ├── app.dart                      # MaterialApp, theme, routing
│   │
│   ├── database/
│   │   ├── database_service.dart     # SQLite initialization
│   │   └── repositories/
│   │       ├── user_repository.dart      # User CRUD
│   │       ├── gallery_repository.dart   # Gallery CRUD
│   │       └── picture_repository.dart   # Picture CRUD
│   │
│   ├── models/
│   │   ├── user.dart                 # User model
│   │   ├── gallery.dart              # Gallery model
│   │   ├── picture.dart              # Picture model
│   │   └── order.dart                # Order model (from JSON)
│   │
│   ├── services/
│   │   ├── api_service.dart          # HTTP client
│   │   ├── auth_service.dart         # Authentication
│   │   ├── file_service.dart         # File operations
│   │   ├── image_service.dart        # Image processing
│   │   ├── gallery_service.dart      # Gallery operations
│   │   └── order_service.dart        # Order processing
│   │
│   ├── state/
│   │   └── app_state.dart            # Global state (ChangeNotifier)
│   │
│   ├── screens/
│   │   ├── login_screen.dart         # Login form
│   │   ├── galleries_screen.dart     # Main dashboard
│   │   ├── gallery_detail_screen.dart # Gallery view
│   │   ├── import_gallery_screen.dart # Import wizard
│   │   └── process_order_screen.dart  # Order processing
│   │
│   └── widgets/
│       └── lightbox.dart             # Image viewer
│
├── linux/                            # Linux build files
├── macos/                            # macOS build files
├── windows/                          # Windows build files
│
├── test/
│   └── widget_test.dart
│
├── pubspec.yaml                      # Dependencies
├── analysis_options.yaml             # Lint rules
└── Dockerfile                        # Linux build container
```

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         FLUTTER APPLICATION                             │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  ┌─────────────────────────────────────────────────────────────────┐   │
│  │                          SCREENS (UI)                            │   │
│  │  ┌───────────┐ ┌───────────┐ ┌───────────┐ ┌───────────────┐   │   │
│  │  │  Login    │ │ Galleries │ │  Import   │ │ Process Order │   │   │
│  │  │  Screen   │ │  Screen   │ │  Screen   │ │    Screen     │   │   │
│  │  └─────┬─────┘ └─────┬─────┘ └─────┬─────┘ └───────┬───────┘   │   │
│  └────────┼─────────────┼─────────────┼───────────────┼───────────┘   │
│           │             │             │               │               │
│           └─────────────┴──────┬──────┴───────────────┘               │
│                                │                                       │
│  ┌─────────────────────────────▼───────────────────────────────────┐   │
│  │                      APP STATE (Provider)                        │   │
│  │                                                                  │   │
│  │  • currentUser        • galleries        • selectedGallery      │   │
│  │  • isAuthenticated    • isLoading        • currentOrder         │   │
│  └──────────────────────────────┬───────────────────────────────────┘   │
│                                 │                                       │
│  ┌──────────────────────────────▼───────────────────────────────────┐   │
│  │                          SERVICES                                 │   │
│  │  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌────────────┐ │   │
│  │  │    Auth     │ │   Gallery   │ │    Order    │ │    API     │ │   │
│  │  │   Service   │ │   Service   │ │   Service   │ │   Service  │ │   │
│  │  └──────┬──────┘ └──────┬──────┘ └──────┬──────┘ └─────┬──────┘ │   │
│  │         │               │               │              │         │   │
│  │  ┌──────┴──────┐ ┌──────┴──────┐ ┌──────┴──────┐      │         │   │
│  │  │    File     │ │   Image     │ │   Archive   │      │         │   │
│  │  │   Service   │ │   Service   │ │   (ZIP)     │      │         │   │
│  │  └─────────────┘ └─────────────┘ └─────────────┘      │         │   │
│  └───────────────────────────────────────────────────────┼─────────┘   │
│                                                          │             │
│  ┌───────────────────────────────────────────────────────▼─────────┐   │
│  │                       DATABASE (SQLite)                          │   │
│  │  ┌────────────┐    ┌─────────────────┐    ┌─────────────────┐   │   │
│  │  │   Users    │    │    Galleries    │    │    Pictures     │   │   │
│  │  │ Repository │    │   Repository    │    │   Repository    │   │   │
│  │  └────────────┘    └─────────────────┘    └─────────────────┘   │   │
│  └──────────────────────────────────────────────────────────────────┘   │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘

                                    │
                                    │ HTTP
                                    ▼

┌─────────────────────────────────────────────────────────────────────────┐
│                           WEB SERVER (Laravel)                          │
│                                                                         │
│  POST /api/auth/login          GET /api/galleries                      │
│  POST /api/galleries           POST /api/galleries/{id}/images         │
│  POST /api/galleries/{id}/finalize    GET /api/orders                  │
│                                                                         │
└─────────────────────────────────────────────────────────────────────────┘
```

---

## Database Schema

### SQLite Schema

```sql
-- Users (single session)
CREATE TABLE users (
    id INTEGER PRIMARY KEY,          -- From web server
    email TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    token TEXT NOT NULL,             -- API token
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

-- Galleries (local)
CREATE TABLE galleries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    folder_path TEXT NOT NULL,       -- Original folder location
    picture_count INTEGER DEFAULT 0,
    submitted_at TEXT,               -- NULL = local only
    web_gallery_id INTEGER,          -- After upload
    web_slug TEXT,                   -- After upload
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Pictures (metadata only)
CREATE TABLE pictures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    gallery_id INTEGER NOT NULL,
    file_path TEXT NOT NULL,         -- Full path to original
    file_name TEXT NOT NULL,         -- KEY FOR MATCHING
    file_size INTEGER NOT NULL,
    width INTEGER NOT NULL,
    height INTEGER NOT NULL,
    web_picture_id INTEGER,          -- After upload
    created_at TEXT NOT NULL,
    FOREIGN KEY (gallery_id) REFERENCES galleries(id) ON DELETE CASCADE
);

-- Indexes
CREATE INDEX idx_galleries_user ON galleries(user_id);
CREATE INDEX idx_pictures_gallery ON pictures(gallery_id);
CREATE INDEX idx_pictures_filename ON pictures(file_name);
```

### Database Location

| Platform | Path |
|----------|------|
| Windows | `%APPDATA%\Fotobook\fotobook.db` |
| macOS | `~/Library/Application Support/Fotobook/fotobook.db` |
| Linux | `~/.local/share/fotobook/fotobook.db` |

---

## Models

### User Model

```dart
class User {
  final int id;
  final String email;
  final String name;
  final String token;
  final DateTime createdAt;
  final DateTime updatedAt;

  User({
    required this.id,
    required this.email,
    required this.name,
    required this.token,
    required this.createdAt,
    required this.updatedAt,
  });

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: json['id'],
      email: json['email'],
      name: json['name'],
      token: json['token'],
      createdAt: DateTime.parse(json['created_at']),
      updatedAt: DateTime.parse(json['updated_at']),
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'email': email,
      'name': name,
      'token': token,
      'created_at': createdAt.toIso8601String(),
      'updated_at': updatedAt.toIso8601String(),
    };
  }

  User copyWith({String? token}) {
    return User(
      id: id,
      email: email,
      name: name,
      token: token ?? this.token,
      createdAt: createdAt,
      updatedAt: DateTime.now(),
    );
  }
}
```

### Gallery Model

```dart
class Gallery {
  final int? id;
  final int userId;
  final String name;
  final String folderPath;
  final int pictureCount;
  final DateTime? submittedAt;
  final int? webGalleryId;
  final String? webSlug;
  final DateTime createdAt;
  final DateTime updatedAt;
  final List<Picture>? pictures;

  Gallery({
    this.id,
    required this.userId,
    required this.name,
    required this.folderPath,
    this.pictureCount = 0,
    this.submittedAt,
    this.webGalleryId,
    this.webSlug,
    required this.createdAt,
    required this.updatedAt,
    this.pictures,
  });

  bool get isSubmitted => submittedAt != null;

  String? get publicUrl {
    if (webSlug == null) return null;
    return '${dotenv.env['API_BASE_URL']?.replaceAll('/api', '')}/gallery/$webSlug';
  }

  factory Gallery.fromMap(Map<String, dynamic> map) {
    return Gallery(
      id: map['id'],
      userId: map['user_id'],
      name: map['name'],
      folderPath: map['folder_path'],
      pictureCount: map['picture_count'] ?? 0,
      submittedAt: map['submitted_at'] != null
          ? DateTime.parse(map['submitted_at'])
          : null,
      webGalleryId: map['web_gallery_id'],
      webSlug: map['web_slug'],
      createdAt: DateTime.parse(map['created_at']),
      updatedAt: DateTime.parse(map['updated_at']),
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'user_id': userId,
      'name': name,
      'folder_path': folderPath,
      'picture_count': pictureCount,
      'submitted_at': submittedAt?.toIso8601String(),
      'web_gallery_id': webGalleryId,
      'web_slug': webSlug,
      'created_at': createdAt.toIso8601String(),
      'updated_at': updatedAt.toIso8601String(),
    };
  }
}
```

### Picture Model

```dart
class Picture {
  final int? id;
  final int galleryId;
  final String filePath;
  final String fileName;
  final int fileSize;
  final int width;
  final int height;
  final int? webPictureId;
  final DateTime createdAt;

  Picture({
    this.id,
    required this.galleryId,
    required this.filePath,
    required this.fileName,
    required this.fileSize,
    required this.width,
    required this.height,
    this.webPictureId,
    required this.createdAt,
  });

  String get formattedSize {
    if (fileSize < 1024) return '$fileSize B';
    if (fileSize < 1024 * 1024) return '${(fileSize / 1024).toStringAsFixed(1)} KB';
    return '${(fileSize / (1024 * 1024)).toStringAsFixed(1)} MB';
  }

  String get dimensions => '${width}x$height';

  factory Picture.fromMap(Map<String, dynamic> map) {
    return Picture(
      id: map['id'],
      galleryId: map['gallery_id'],
      filePath: map['file_path'],
      fileName: map['file_name'],
      fileSize: map['file_size'],
      width: map['width'],
      height: map['height'],
      webPictureId: map['web_picture_id'],
      createdAt: DateTime.parse(map['created_at']),
    );
  }

  Map<String, dynamic> toMap() {
    return {
      'gallery_id': galleryId,
      'file_path': filePath,
      'file_name': fileName,
      'file_size': fileSize,
      'width': width,
      'height': height,
      'web_picture_id': webPictureId,
      'created_at': createdAt.toIso8601String(),
    };
  }
}
```

### Order Model

```dart
class Order {
  final int id;
  final int? localGalleryId;
  final String galleryName;
  final String clientName;
  final String clientEmail;
  final List<OrderItem> selectedPictures;
  final DateTime createdAt;

  Order({
    required this.id,
    this.localGalleryId,
    required this.galleryName,
    required this.clientName,
    required this.clientEmail,
    required this.selectedPictures,
    required this.createdAt,
  });

  factory Order.fromJson(Map<String, dynamic> json) {
    return Order(
      id: json['order_id'],
      localGalleryId: json['local_gallery_id'],
      galleryName: json['gallery_name'],
      clientName: json['client_name'],
      clientEmail: json['client_email'],
      selectedPictures: (json['selected_pictures'] as List)
          .map((p) => OrderItem.fromJson(p))
          .toList(),
      createdAt: DateTime.parse(json['created_at']),
    );
  }
}

class OrderItem {
  final String filename;

  OrderItem({required this.filename});

  factory OrderItem.fromJson(Map<String, dynamic> json) {
    return OrderItem(filename: json['filename']);
  }
}
```

---

## Services

### ApiService

```dart
class ApiService {
  final String baseUrl;
  String? _token;
  final http.Client _client;

  ApiService({required this.baseUrl}) : _client = http.Client();

  void setToken(String token) => _token = token;

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    if (_token != null) 'Authorization': 'Bearer $_token',
  };

  Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await _client.post(
      Uri.parse('$baseUrl/auth/login'),
      headers: _headers,
      body: jsonEncode({'email': email, 'password': password}),
    );

    if (response.statusCode != 200) {
      throw ApiException('Login failed', response.statusCode);
    }

    return jsonDecode(response.body);
  }

  Future<Map<String, dynamic>> createGallery(String name, int? localId) async {
    final response = await _client.post(
      Uri.parse('$baseUrl/galleries'),
      headers: _headers,
      body: jsonEncode({
        'name': name,
        'local_gallery_id': localId,
      }),
    );

    if (response.statusCode != 200 && response.statusCode != 201) {
      throw ApiException('Failed to create gallery', response.statusCode);
    }

    return jsonDecode(response.body);
  }

  Future<void> uploadGalleryImage(
    int galleryId,
    File imageFile,
    String filename,
    int orderIndex,
  ) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('$baseUrl/galleries/$galleryId/images'),
    );

    request.headers.addAll(_headers);
    request.fields['filename'] = filename;
    request.fields['order_index'] = orderIndex.toString();
    request.files.add(await http.MultipartFile.fromPath('image', imageFile.path));

    final response = await request.send();

    if (response.statusCode != 200 && response.statusCode != 201) {
      throw ApiException('Failed to upload image', response.statusCode);
    }
  }
}
```

### GalleryService

```dart
class GalleryService {
  final DatabaseService _db;
  final ApiService _api;
  final FileService _fileService;
  final ImageService _imageService;

  GalleryService({
    required DatabaseService db,
    required ApiService api,
    required FileService fileService,
    required ImageService imageService,
  })  : _db = db,
        _api = api,
        _fileService = fileService,
        _imageService = imageService;

  Future<Gallery> importGallery(int userId, String name, String folderPath) async {
    // Scan folder for images
    final imageFiles = await _fileService.scanFolderForImages(folderPath);

    // Create gallery record
    final gallery = Gallery(
      userId: userId,
      name: name,
      folderPath: folderPath,
      pictureCount: imageFiles.length,
      createdAt: DateTime.now(),
      updatedAt: DateTime.now(),
    );

    final galleryId = await _db.galleries.create(gallery);

    // Create picture records
    final pictures = <Picture>[];
    for (int i = 0; i < imageFiles.length; i++) {
      final file = imageFiles[i];
      final info = await _imageService.getImageInfo(file);

      pictures.add(Picture(
        galleryId: galleryId,
        filePath: file.path,
        fileName: path.basename(file.path),
        fileSize: await file.length(),
        width: info.width,
        height: info.height,
        createdAt: DateTime.now(),
      ));
    }

    await _db.pictures.createMany(pictures);

    return gallery.copyWith(id: galleryId);
  }

  Future<void> submitGallery(Gallery gallery, Function(int, int) onProgress) async {
    // 1. Create gallery on server
    final webGallery = await _api.createGallery(gallery.name, gallery.id);

    // 2. Get pictures
    final pictures = await _db.pictures.getAllForGallery(gallery.id!);

    // 3. Compress and upload each image
    final tempDir = await _imageService.createTempCompressedDir();

    try {
      for (int i = 0; i < pictures.length; i++) {
        onProgress(i + 1, pictures.length);

        final picture = pictures[i];
        final sourceFile = File(picture.filePath);

        // Compress image
        final compressedFile = await _imageService.compressImage(
          sourceFile,
          tempDir,
          picture.fileName,
        );

        // Upload
        await _api.uploadGalleryImage(
          webGallery['gallery_id'],
          compressedFile,
          picture.fileName,
          i,
        );
      }

      // 4. Finalize gallery
      await _api.finalizeGallery(webGallery['gallery_id']);

      // 5. Update local record
      await _db.galleries.markAsSubmitted(
        gallery.id!,
        webGallery['gallery_id'],
        webGallery['slug'],
      );
    } finally {
      await _imageService.cleanupTempDir(tempDir);
    }
  }

  Future<void> deleteGallery(int galleryId) async {
    // CRITICAL: Only delete database records, NEVER delete files
    await _db.pictures.deleteAllForGallery(galleryId);
    await _db.galleries.delete(galleryId);
  }
}
```

### OrderService

```dart
class OrderService {
  final FileService _fileService;
  final DatabaseService _db;

  OrderService({
    required FileService fileService,
    required DatabaseService db,
  })  : _fileService = fileService,
        _db = db;

  Future<Order> loadOrderFromJson(String filePath) async {
    final content = await _fileService.readJsonFile(filePath);
    return Order.fromJson(content);
  }

  Future<Gallery?> findMatchingGallery(Order order, int userId) async {
    final galleries = await _db.galleries.getAllForUser(userId);

    // 1. Try matching by local_gallery_id
    if (order.localGalleryId != null) {
      final match = galleries.firstWhereOrNull(
        (g) => g.id == order.localGalleryId,
      );
      if (match != null) return match;
    }

    // 2. Try matching by name
    return galleries.firstWhereOrNull(
      (g) => g.name.toLowerCase() == order.galleryName.toLowerCase(),
    );
  }

  Future<List<MatchedFile>> matchOrderToGallery(Order order, Gallery gallery) async {
    final pictures = await _db.pictures.getAllForGallery(gallery.id!);
    final matched = <MatchedFile>[];

    for (final item in order.selectedPictures) {
      final picture = pictures.firstWhereOrNull(
        (p) => p.fileName == item.filename,
      );

      matched.add(MatchedFile(
        filename: item.filename,
        found: picture != null,
        localPath: picture?.filePath,
      ));
    }

    return matched;
  }

  Future<File> createZipFromOrder(
    Order order,
    List<MatchedFile> matches,
    String outputPath,
  ) async {
    final archive = Archive();

    for (final match in matches) {
      if (match.found && match.localPath != null) {
        final file = File(match.localPath!);
        final bytes = await file.readAsBytes();
        archive.addFile(ArchiveFile(match.filename, bytes.length, bytes));
      }
    }

    final zipData = ZipEncoder().encode(archive);
    final outputFile = File(outputPath);
    await outputFile.writeAsBytes(zipData!);

    return outputFile;
  }

  String generateZipFileName(Order order) {
    final sanitizedName = order.clientName
        .replaceAll(RegExp(r'[^\w\s]'), '')
        .replaceAll(' ', '_');
    final count = order.selectedPictures.length;
    return '${sanitizedName}_${order.galleryName}_${count}_photos.zip';
  }
}

class MatchedFile {
  final String filename;
  final bool found;
  final String? localPath;

  MatchedFile({
    required this.filename,
    required this.found,
    this.localPath,
  });
}
```

---

## State Management

### AppState (ChangeNotifier)

```dart
class AppState extends ChangeNotifier {
  // Dependencies (injected)
  final AuthService _authService;
  final GalleryService _galleryService;
  final OrderService _orderService;

  // State
  User? _currentUser;
  List<Gallery> _galleries = [];
  Gallery? _selectedGallery;
  Order? _currentOrder;
  List<MatchedFile>? _matchedFiles;
  bool _isLoading = false;
  String? _error;

  // Getters
  User? get currentUser => _currentUser;
  bool get isAuthenticated => _currentUser != null;
  List<Gallery> get galleries => _galleries;
  Gallery? get selectedGallery => _selectedGallery;
  Order? get currentOrder => _currentOrder;
  List<MatchedFile>? get matchedFiles => _matchedFiles;
  bool get isLoading => _isLoading;
  String? get error => _error;

  AppState({
    required AuthService authService,
    required GalleryService galleryService,
    required OrderService orderService,
  })  : _authService = authService,
        _galleryService = galleryService,
        _orderService = orderService;

  // Auth
  Future<void> login(String email, String password) async {
    _setLoading(true);
    try {
      _currentUser = await _authService.login(email, password);
      await loadGalleries();
      notifyListeners();
    } catch (e) {
      _setError(e.toString());
    } finally {
      _setLoading(false);
    }
  }

  Future<void> logout() async {
    await _authService.logout();
    _currentUser = null;
    _galleries = [];
    _selectedGallery = null;
    notifyListeners();
  }

  Future<void> restoreSession() async {
    _currentUser = await _authService.restoreSession();
    if (_currentUser != null) {
      await loadGalleries();
    }
    notifyListeners();
  }

  // Galleries
  Future<void> loadGalleries() async {
    if (_currentUser == null) return;
    _galleries = await _galleryService.getGalleriesForUser(_currentUser!.id);
    notifyListeners();
  }

  Future<void> importGallery(String name, String folderPath) async {
    _setLoading(true);
    try {
      final gallery = await _galleryService.importGallery(
        _currentUser!.id,
        name,
        folderPath,
      );
      _galleries.add(gallery);
      notifyListeners();
    } finally {
      _setLoading(false);
    }
  }

  Future<void> submitGallery(Gallery gallery, Function(int, int) onProgress) async {
    await _galleryService.submitGallery(gallery, onProgress);
    await loadGalleries();
  }

  Future<void> deleteGallery(int galleryId) async {
    await _galleryService.deleteGallery(galleryId);
    _galleries.removeWhere((g) => g.id == galleryId);
    if (_selectedGallery?.id == galleryId) {
      _selectedGallery = null;
    }
    notifyListeners();
  }

  // Orders
  Future<void> loadOrderFromJson(String filePath) async {
    _currentOrder = await _orderService.loadOrderFromJson(filePath);
    notifyListeners();
  }

  Future<Gallery?> findMatchingGallery() async {
    if (_currentOrder == null || _currentUser == null) return null;
    return _orderService.findMatchingGallery(_currentOrder!, _currentUser!.id);
  }

  Future<void> matchOrderToGallery(Gallery gallery) async {
    if (_currentOrder == null) return;
    _matchedFiles = await _orderService.matchOrderToGallery(_currentOrder!, gallery);
    notifyListeners();
  }

  Future<File> createOrderZip(String outputPath) async {
    if (_currentOrder == null || _matchedFiles == null) {
      throw StateError('No order or matches');
    }
    return _orderService.createZipFromOrder(_currentOrder!, _matchedFiles!, outputPath);
  }

  // Helpers
  void _setLoading(bool value) {
    _isLoading = value;
    notifyListeners();
  }

  void _setError(String? message) {
    _error = message;
    notifyListeners();
  }
}
```

---

## Screens

### Screen Summary

| Screen | Purpose | Key Features |
|--------|---------|--------------|
| `LoginScreen` | Authentication | Email/password form, error handling |
| `GalleriesScreen` | Main dashboard | Sidebar list, gallery selection, navigation |
| `GalleryDetailScreen` | Gallery view | Picture grid, upload, add/remove |
| `ImportGalleryScreen` | Import wizard | Folder picker, drag-drop, preview |
| `ProcessOrderScreen` | Order processing | JSON load, matching, ZIP creation |

### Screen Flow

```
┌─────────────────────────────────────────────────────────────┐
│                        APP LAUNCH                           │
└─────────────────────────┬───────────────────────────────────┘
                          │
                          ▼
                  ┌───────────────┐
                  │ Has Session?  │
                  └───────┬───────┘
                          │
            ┌─────────────┴─────────────┐
            │ No                        │ Yes
            ▼                           ▼
    ┌───────────────┐           ┌───────────────┐
    │ LoginScreen   │           │ GalleriesScreen│
    └───────┬───────┘           └───────┬───────┘
            │ Login Success             │
            └───────────────────────────┘
                          │
         ┌────────────────┼────────────────┐
         │                │                │
         ▼                ▼                ▼
┌─────────────────┐ ┌───────────┐ ┌────────────────┐
│ ImportGallery   │ │ Gallery   │ │ ProcessOrder   │
│    Screen       │ │ Detail    │ │    Screen      │
└─────────────────┘ └───────────┘ └────────────────┘
```

---

## Widgets

### Lightbox Widget

```dart
class Lightbox extends StatefulWidget {
  final List<File> images;
  final int initialIndex;
  final Function(int)? onSelect;

  const Lightbox({
    required this.images,
    this.initialIndex = 0,
    this.onSelect,
  });

  @override
  State<Lightbox> createState() => _LightboxState();
}

class _LightboxState extends State<Lightbox> {
  late int _currentIndex;
  late PageController _pageController;

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    _pageController = PageController(initialPage: _currentIndex);
  }

  void _handleKeyEvent(RawKeyEvent event) {
    if (event is! RawKeyDownEvent) return;

    switch (event.logicalKey) {
      case LogicalKeyboardKey.arrowLeft:
        _goToPrevious();
        break;
      case LogicalKeyboardKey.arrowRight:
        _goToNext();
        break;
      case LogicalKeyboardKey.space:
        widget.onSelect?.call(_currentIndex);
        break;
      case LogicalKeyboardKey.escape:
        Navigator.pop(context);
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    return RawKeyboardListener(
      focusNode: FocusNode()..requestFocus(),
      onKey: _handleKeyEvent,
      child: Scaffold(
        backgroundColor: Colors.black,
        body: Stack(
          children: [
            PageView.builder(
              controller: _pageController,
              itemCount: widget.images.length,
              onPageChanged: (index) => setState(() => _currentIndex = index),
              itemBuilder: (context, index) {
                return InteractiveViewer(
                  child: Image.file(
                    widget.images[index],
                    fit: BoxFit.contain,
                  ),
                );
              },
            ),
            // Navigation controls
            _buildControls(),
            // Counter
            _buildCounter(),
          ],
        ),
      ),
    );
  }
}
```

---

## API Integration

### Request Flow

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   Desktop   │────▶│  ApiService │────▶│ Web Server  │
│     App     │     │             │     │  (Laravel)  │
└─────────────┘     └─────────────┘     └─────────────┘
      │                   │                   │
      │ 1. Login          │                   │
      │─────────────────▶│                   │
      │                   │ POST /api/auth/login
      │                   │──────────────────▶│
      │                   │                   │
      │                   │   { token, user } │
      │                   │◀──────────────────│
      │   User + Token    │                   │
      │◀──────────────────│                   │
      │                   │                   │
      │ 2. Upload Gallery │                   │
      │─────────────────▶│                   │
      │                   │ POST /api/galleries
      │                   │ + Bearer Token    │
      │                   │──────────────────▶│
      │                   │                   │
      │                   │ For each image:   │
      │                   │ POST /galleries/{id}/images
      │                   │──────────────────▶│
      │                   │                   │
      │                   │ POST /galleries/{id}/finalize
      │                   │──────────────────▶│
      │                   │                   │
      │   Success         │                   │
      │◀──────────────────│                   │
```

### Authentication

```dart
// Login: Get token
final response = await _api.login(email, password);
final token = response['token'];

// Set token for subsequent requests
_api.setToken(token);

// All requests now include Authorization header
// Authorization: Bearer <token>
```

---

## File Operations

### Supported Image Formats

```dart
static const supportedExtensions = [
  '.jpg', '.jpeg', '.png', '.gif', '.webp', '.bmp'
];

Future<List<File>> scanFolderForImages(String folderPath) async {
  final dir = Directory(folderPath);
  final files = <File>[];

  await for (final entity in dir.list(recursive: false)) {
    if (entity is File) {
      final ext = path.extension(entity.path).toLowerCase();
      if (supportedExtensions.contains(ext)) {
        files.add(entity);
      }
    }
  }

  // Sort by filename
  files.sort((a, b) =>
    path.basename(a.path).compareTo(path.basename(b.path)));

  return files;
}
```

### File Picker

```dart
Future<String?> pickFolder() async {
  final result = await FilePicker.platform.getDirectoryPath();
  return result;
}

Future<String?> pickJsonFile() async {
  final result = await FilePicker.platform.pickFiles(
    type: FileType.custom,
    allowedExtensions: ['json'],
  );
  return result?.files.single.path;
}

Future<String?> pickSaveLocation(String suggestedName) async {
  final result = await FilePicker.platform.saveFile(
    fileName: suggestedName,
    type: FileType.custom,
    allowedExtensions: ['zip'],
  );
  return result;
}
```

---

## Image Processing

### Compression

```dart
class ImageService {
  static const maxWidth = 1920;
  static const maxHeight = 1080;

  Future<File> compressImage(
    File source,
    Directory tempDir,
    String filename,
  ) async {
    // Read image
    final bytes = await source.readAsBytes();
    final image = img.decodeImage(bytes);

    if (image == null) throw Exception('Cannot decode image');

    // Resize if needed
    img.Image resized;
    if (image.width > maxWidth || image.height > maxHeight) {
      resized = img.copyResize(
        image,
        width: image.width > image.height ? maxWidth : null,
        height: image.height >= image.width ? maxHeight : null,
      );
    } else {
      resized = image;
    }

    // Encode as PNG
    final compressed = img.encodePng(resized);

    // Write to temp file
    final outputPath = path.join(tempDir.path, filename);
    final outputFile = File(outputPath);
    await outputFile.writeAsBytes(compressed);

    return outputFile;
  }

  Future<ImageInfo> getImageInfo(File file) async {
    final bytes = await file.readAsBytes();
    final image = img.decodeImage(bytes);

    return ImageInfo(
      width: image?.width ?? 0,
      height: image?.height ?? 0,
    );
  }
}
```

---

## Build & Distribution

### Flutter Build Commands

```bash
# Development
flutter run -d linux
flutter run -d windows
flutter run -d macos

# Release builds
flutter build linux --release
flutter build windows --release
flutter build macos --release
```

### Docker Build (Linux)

```dockerfile
# Dockerfile
FROM ubuntu:22.04 AS builder

# Install Flutter
RUN git clone https://github.com/flutter/flutter.git /flutter
ENV PATH="/flutter/bin:$PATH"
RUN flutter doctor

# Build app
WORKDIR /app
COPY . .
RUN flutter pub get
RUN flutter build linux --release

# Output stage
FROM scratch AS artifact
COPY --from=builder /app/build/linux/x64/release/bundle /fotobook-linux
```

```bash
# Build and extract
docker build --target artifact --output type=local,dest=./dist .
```

### Output Locations

| Platform | Output Path |
|----------|-------------|
| Linux | `build/linux/x64/release/bundle/` |
| Windows | `build/windows/x64/runner/Release/` |
| macOS | `build/macos/Build/Products/Release/` |

---

## Testing

### Running Tests

```bash
# All tests
flutter test

# Single file
flutter test test/widget_test.dart

# With coverage
flutter test --coverage
```

### Test Structure

```dart
void main() {
  group('GalleryService', () {
    late MockDatabaseService mockDb;
    late MockApiService mockApi;
    late GalleryService service;

    setUp(() {
      mockDb = MockDatabaseService();
      mockApi = MockApiService();
      service = GalleryService(db: mockDb, api: mockApi);
    });

    test('importGallery creates gallery and pictures', () async {
      // Arrange
      when(mockDb.galleries.create(any)).thenAnswer((_) async => 1);

      // Act
      final gallery = await service.importGallery(1, 'Test', '/path');

      // Assert
      expect(gallery.name, 'Test');
      verify(mockDb.galleries.create(any)).called(1);
    });
  });
}
```

---

## Backend (Server) Selection

There is no `.env` file. On first start the app shows `ConnectScreen`, where the user types the server
address (`local.fotobook.com/api`, with or without `http(s)://` and a trailing slash). `normalizeBackendUrl()`
in `lib/services/backend_url.dart` turns it into the API base URL (`https://` by default, `/api` appended when
missing), `AppState.connectToBackend()` checks that a Fotobook API answers there, keeps it in `ApiService.baseUrl`
and saves it to `backend_url.txt` next to the database (it survives logout). The login screen shows the current
server with a "Change" link.

---

*Last updated: December 2024*
