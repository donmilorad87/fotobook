# Fotobook Web Application - Development Documentation

## Table of Contents

1. [Technology Stack](#technology-stack)
2. [Directory Structure](#directory-structure)
3. [Database Schema](#database-schema)
4. [Routes & API](#routes--api)
5. [Controllers](#controllers)
6. [Models](#models)
7. [Services](#services)
8. [Middleware](#middleware)
9. [Views & Frontend](#views--frontend)
10. [JavaScript Architecture](#javascript-architecture)
11. [SCSS Architecture](#scss-architecture)
12. [Console Commands](#console-commands)
13. [Testing](#testing)
14. [Development Workflow](#development-workflow)

---

## Technology Stack

| Component | Technology | Version |
|-----------|------------|---------|
| **Framework** | Laravel | 12.x |
| **Language** | PHP | 8.4 |
| **Database** | PostgreSQL | 16 |
| **Cache** | Redis | 7 |
| **Message Queue** | RabbitMQ | 3.13 |
| **Frontend Build** | Vite | 6.x |
| **CSS Preprocessor** | SCSS | - |
| **JavaScript** | Vanilla ES6 | - |

### Key Packages

```json
{
  "require": {
    "laravel/framework": "^12.0",
    "laravel/socialite": "^5.0",
    "google/apiclient": "^2.0",
    "php-amqplib/php-amqplib": "^3.0"
  }
}
```

---

## Directory Structure

```
web/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── RabbitMQImageWorker.php      # Image fetch worker
│   │       └── RabbitMQUploadWorker.php     # Image upload worker
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   │   ├── AuthController.php       # POST /api/auth/login
│   │   │   │   ├── GalleryController.php    # Gallery API endpoints
│   │   │   │   └── OrderController.php      # Order API endpoints
│   │   │   │
│   │   │   ├── Auth/
│   │   │   │   ├── GoogleAuthController.php # Google OAuth
│   │   │   │   ├── LoginController.php      # Web login
│   │   │   │   └── RegisterController.php   # Registration
│   │   │   │
│   │   │   ├── DashboardController.php      # Dashboard view
│   │   │   ├── DownloadController.php       # Desktop download
│   │   │   ├── GalleryController.php        # Gallery CRUD
│   │   │   ├── OrderController.php          # Order management
│   │   │   ├── ProfileController.php        # User profile
│   │   │   └── PublicGalleryController.php  # Public gallery
│   │   │
│   │   └── Middleware/
│   │       ├── ApiTokenAuth.php             # Bearer token auth
│   │       └── EnsureGoogleConnected.php    # Google check
│   │
│   ├── Models/
│   │   ├── Gallery.php                      # Gallery model
│   │   ├── Order.php                        # Order model
│   │   ├── Picture.php                      # Picture model
│   │   └── User.php                         # User model
│   │
│   ├── Policies/
│   │   ├── GalleryPolicy.php                # Gallery authorization
│   │   └── OrderPolicy.php                  # Order authorization
│   │
│   └── Services/
│       ├── GalleryService.php               # Gallery operations
│       ├── GoogleDriveService.php           # Google Drive API
│       ├── ImageCacheService.php            # Cache management
│       ├── ImageFetchHandler.php            # RabbitMQ fetch
│       ├── ImageUploadHandler.php           # RabbitMQ upload
│       └── RabbitMQService.php              # RabbitMQ client
│
├── bootstrap/
│   ├── app.php                              # Application bootstrap
│   └── providers.php                        # Service providers
│
├── config/
│   ├── app.php                              # App configuration
│   ├── auth.php                             # Authentication
│   ├── database.php                         # Database config
│   ├── rabbitmq.php                         # RabbitMQ config
│   ├── services.php                         # External services
│   └── ...
│
├── database/
│   ├── factories/
│   │   └── UserFactory.php                  # Test factory
│   ├── migrations/
│   │   ├── create_users_table.php
│   │   ├── create_galleries_table.php
│   │   ├── create_pictures_table.php
│   │   ├── create_orders_table.php
│   │   └── ...
│   └── seeders/
│       └── DatabaseSeeder.php
│
├── public/
│   ├── build/                               # Vite output
│   ├── images/
│   │   ├── placeholder.svg                  # Loading placeholder
│   │   └── placeholder-error.svg            # Error placeholder
│   ├── js/
│   │   └── image-cache-service.js           # IndexedDB cache
│   └── index.php                            # Entry point
│
├── resources/
│   ├── css/
│   │   ├── app.scss                         # Main entry
│   │   ├── _variables.scss                  # Design tokens
│   │   ├── _mixins.scss                     # SCSS mixins
│   │   ├── _base.scss                       # Reset & base
│   │   ├── components/                      # Component styles
│   │   ├── layouts/                         # Layout styles
│   │   └── pages/                           # Page styles
│   │
│   ├── js/
│   │   ├── app.js                           # Main application
│   │   ├── gallery-selection.js             # Photo selection
│   │   ├── google-image-loader.js           # Image loading
│   │   └── lightbox.js                      # Image viewer
│   │
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php                # Authenticated
│       │   ├── auth.blade.php               # Login/register
│       │   └── public.blade.php             # Public gallery
│       ├── components/
│       │   ├── header.blade.php
│       │   └── sidebar.blade.php
│       ├── auth/
│       ├── dashboard/
│       ├── galleries/
│       ├── google/
│       ├── orders/
│       ├── profile/
│       ├── public/
│       └── download/
│
├── routes/
│   ├── api.php                              # API routes
│   ├── web.php                              # Web routes
│   └── console.php                          # CLI routes
│
├── storage/
│   ├── app/public/                          # Public uploads
│   ├── framework/                           # Cache, sessions
│   └── logs/                                # Application logs
│
├── tests/
│   ├── Feature/
│   └── Unit/
│
├── .env                                     # Environment
├── .env.example                             # Template
├── composer.json                            # PHP dependencies
├── package.json                             # Node dependencies
├── vite.config.js                           # Vite configuration
└── Dockerfile                               # Container build
```

---

## Database Schema

### Entity Relationship Diagram

```
┌─────────────────┐       ┌─────────────────┐       ┌─────────────────┐
│     USERS       │       │    GALLERIES    │       │    PICTURES     │
├─────────────────┤       ├─────────────────┤       ├─────────────────┤
│ id              │──┐    │ id              │──┐    │ id              │
│ name            │  │    │ user_id (FK)────│──┘    │ gallery_id (FK)─│──┐
│ email (unique)  │  │    │ name            │       │ original_filename│  │
│ password        │  └───▶│ slug (unique)   │       │ google_drive_url│  │
│ google_access_  │       │ google_drive_   │       │ google_drive_   │  │
│   token         │       │   folder_id     │       │   file_id       │  │
│ google_refresh_ │       │ local_gallery_id│       │ order_index     │  │
│   token         │       │ created_at      │       │ created_at      │  │
│ google_token_   │       │ updated_at      │       │ updated_at      │  │
│   expires_at    │       └─────────────────┘       └─────────────────┘  │
│ google_email    │              │                                       │
│ api_token       │              │ 1:N                                   │
│ created_at      │              │                                       │
│ updated_at      │              ▼                                       │
└─────────────────┘       ┌─────────────────┐                           │
                          │     ORDERS      │                           │
                          ├─────────────────┤                           │
                          │ id              │                           │
                          │ gallery_id (FK)─│───────────────────────────┘
                          │ client_name     │
                          │ client_email    │
                          │ selected_       │ (JSONB array of picture IDs)
                          │   picture_ids   │
                          │ created_at      │
                          │ updated_at      │
                          └─────────────────┘
```

### Migration Files

| Migration | Table | Key Columns |
|-----------|-------|-------------|
| `create_users_table` | users | id, name, email, password |
| `add_google_fields_to_users` | users | google_access_token, google_refresh_token, api_token |
| `add_google_email_to_users` | users | google_email |
| `create_galleries_table` | galleries | id, user_id, name, slug |
| `add_google_drive_folder_id` | galleries | google_drive_folder_id |
| `add_local_gallery_id` | galleries | local_gallery_id |
| `create_pictures_table` | pictures | id, gallery_id, original_filename, google_drive_* |
| `create_orders_table` | orders | id, gallery_id, client_*, selected_picture_ids |

---

## Routes & API

### Web Routes (`routes/web.php`)

```php
// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

// Public Gallery (no auth)
Route::get('/gallery/{slug}', [PublicGalleryController::class, 'show'])->name('public.gallery');
Route::post('/gallery/{slug}/order', [PublicGalleryController::class, 'submitSelection'])->name('public.gallery.order');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Google OAuth
    Route::get('/google/connect', [GoogleAuthController::class, 'show'])->name('google.connect');
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::post('/google/disconnect', [GoogleAuthController::class, 'disconnect'])->name('google.disconnect');

    // Requires Google Connection
    Route::middleware('google.connected')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/download', [DownloadController::class, 'index'])->name('download');

        // Galleries
        Route::get('/galleries', [GalleryController::class, 'index'])->name('galleries.index');
        Route::get('/galleries/{gallery}', [GalleryController::class, 'show'])->name('galleries.show');
        Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');

        // Orders
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/export', [OrderController::class, 'exportJson'])->name('orders.export');

        // Profile
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });
});
```

### API Routes (`routes/api.php`)

```php
// Public API
Route::post('/auth/login', [Api\AuthController::class, 'login']);

// Protected API (requires Bearer token)
Route::middleware('api.token')->group(function () {
    // Galleries
    Route::get('/galleries', [Api\GalleryController::class, 'index']);
    Route::post('/galleries', [Api\GalleryController::class, 'store']);
    Route::post('/galleries/{gallery}/images', [Api\GalleryController::class, 'uploadImage']);
    Route::post('/galleries/{gallery}/finalize', [Api\GalleryController::class, 'finalize']);

    // Orders
    Route::get('/orders', [Api\OrderController::class, 'index']);
});
```

### Route Summary

| Method | URI | Controller | Middleware |
|--------|-----|------------|------------|
| GET | `/` | redirect to login | - |
| GET/POST | `/login` | LoginController | guest |
| GET/POST | `/register` | RegisterController | guest |
| POST | `/logout` | LoginController | auth |
| GET | `/gallery/{slug}` | PublicGalleryController | - |
| POST | `/gallery/{slug}/order` | PublicGalleryController | - |
| GET | `/google/connect` | GoogleAuthController | auth |
| GET | `/google/redirect` | GoogleAuthController | auth |
| GET | `/google/callback` | GoogleAuthController | auth |
| POST | `/google/disconnect` | GoogleAuthController | auth |
| GET | `/dashboard` | DashboardController | auth, google |
| GET | `/galleries` | GalleryController | auth, google |
| GET | `/galleries/{gallery}` | GalleryController | auth, google |
| DELETE | `/galleries/{gallery}` | GalleryController | auth, google |
| GET | `/orders` | OrderController | auth, google |
| GET | `/orders/{order}` | OrderController | auth, google |
| GET | `/orders/{order}/export` | OrderController | auth, google |
| POST | `/api/auth/login` | Api\AuthController | - |
| GET | `/api/galleries` | Api\GalleryController | api.token |
| POST | `/api/galleries` | Api\GalleryController | api.token |
| POST | `/api/galleries/{id}/images` | Api\GalleryController | api.token |
| POST | `/api/galleries/{id}/finalize` | Api\GalleryController | api.token |
| GET | `/api/orders` | Api\OrderController | api.token |

---

## Controllers

### Web Controllers

#### DashboardController

```php
class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return view('dashboard.index', [
            'galleryCount' => $user->galleries()->count(),
            'orderCount' => Order::whereIn('gallery_id', $user->galleries()->pluck('id'))->count(),
            'pictureCount' => Picture::whereIn('gallery_id', $user->galleries()->pluck('id'))->count(),
            'recentGalleries' => $user->galleries()->withCount(['pictures', 'orders'])->latest()->take(4)->get(),
            'recentOrders' => Order::whereIn('gallery_id', $user->galleries()->pluck('id'))
                ->with('gallery')->latest()->take(5)->get(),
        ]);
    }
}
```

#### GalleryController

```php
class GalleryController extends Controller
{
    public function index()
    {
        $galleries = Auth::user()->galleries()
            ->withCount(['pictures', 'orders'])
            ->latest()
            ->paginate(12);

        return view('galleries.index', compact('galleries'));
    }

    public function show(Gallery $gallery)
    {
        $this->authorize('view', $gallery);
        $gallery->load(['pictures', 'orders']);
        return view('galleries.show', compact('gallery'));
    }

    public function destroy(Gallery $gallery, GalleryService $galleryService)
    {
        $this->authorize('delete', $gallery);
        $galleryService->deleteGallery($gallery);
        return redirect()->route('galleries.index')->with('success', 'Gallery deleted.');
    }
}
```

#### PublicGalleryController

```php
class PublicGalleryController extends Controller
{
    public function show(string $slug)
    {
        $gallery = Gallery::where('slug', $slug)
            ->with(['pictures' => fn($q) => $q->orderBy('order_index'), 'user'])
            ->firstOrFail();

        return view('public.gallery', compact('gallery'));
    }

    public function submitSelection(Request $request, string $slug)
    {
        $gallery = Gallery::where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_email' => 'required|email|max:255',
            'selected_pictures' => 'required|array|min:1',
            'selected_pictures.*' => 'exists:pictures,id',
        ]);

        Order::create([
            'gallery_id' => $gallery->id,
            'client_name' => $validated['client_name'],
            'client_email' => $validated['client_email'],
            'selected_picture_ids' => $validated['selected_pictures'],
        ]);

        return response()->json(['success' => true]);
    }
}
```

### API Controllers

#### Api\AuthController

```php
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $user = Auth::user();

        if (!$user->isGoogleConnected()) {
            return response()->json(['error' => 'Google Drive not connected'], 403);
        }

        $token = $user->generateApiToken();

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }
}
```

#### Api\GalleryController

```php
class GalleryController extends Controller
{
    public function store(Request $request, GalleryService $galleryService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'local_gallery_id' => 'nullable|integer',
        ]);

        $gallery = $galleryService->createGallery(
            Auth::user(),
            $validated['name'],
            $validated['local_gallery_id'] ?? null
        );

        return response()->json([
            'gallery_id' => $gallery->id,
            'slug' => $gallery->slug,
            'folder_id' => $gallery->google_drive_folder_id,
        ]);
    }

    public function uploadImage(Request $request, Gallery $gallery)
    {
        $this->authorize('update', $gallery);

        $request->validate([
            'image' => 'required|image|max:51200', // 50MB
            'filename' => 'required|string',
            'order_index' => 'nullable|integer',
        ]);

        // Queue image upload via RabbitMQ
        $rabbitMQ = app(RabbitMQService::class);
        $rabbitMQ->publishImageUpload([
            'gallery_id' => $gallery->id,
            'user_id' => Auth::id(),
            'filename' => $request->filename,
            'order_index' => $request->order_index ?? 0,
            'image_data' => base64_encode($request->file('image')->get()),
        ]);

        return response()->json(['queued' => true]);
    }
}
```

---

## Models

### User Model

```php
class User extends Authenticatable
{
    protected $fillable = [
        'name', 'email', 'password',
        'google_access_token', 'google_refresh_token',
        'google_token_expires_at', 'google_email', 'api_token',
    ];

    protected $hidden = [
        'password', 'remember_token',
        'google_access_token', 'google_refresh_token', 'api_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'google_token_expires_at' => 'datetime',
        'password' => 'hashed',
    ];

    // Relationships
    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class);
    }

    // Methods
    public function isGoogleConnected(): bool
    {
        return !empty($this->google_access_token);
    }

    public function generateApiToken(): string
    {
        $plainToken = Str::random(80);
        $this->api_token = hash('sha256', $plainToken);
        $this->save();
        return $plainToken;
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->name))
            ->take(2)
            ->map(fn($w) => strtoupper($w[0]))
            ->join('');
    }
}
```

### Gallery Model

```php
class Gallery extends Model
{
    protected $fillable = [
        'user_id', 'name', 'slug',
        'google_drive_folder_id', 'local_gallery_id',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($gallery) {
            $gallery->slug = $gallery->generateUniqueSlug($gallery->name);
        });
    }

    // Relationships
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function pictures(): HasMany { return $this->hasMany(Picture::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }

    // Accessors
    public function getPublicUrlAttribute(): string
    {
        return route('public.gallery', $this->slug);
    }

    public function getCoverFileIdAttribute(): ?string
    {
        return $this->pictures()->orderBy('order_index')->first()?->file_id;
    }

    // Methods
    public function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $random = Str::lower(Str::random(6));
        return "{$base}-{$random}";
    }
}
```

### Picture Model

```php
class Picture extends Model
{
    protected $fillable = [
        'gallery_id', 'original_filename',
        'google_drive_url', 'google_drive_file_id', 'order_index',
    ];

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    public function getFileIdAttribute(): ?string
    {
        if ($this->google_drive_file_id) {
            return $this->google_drive_file_id;
        }
        // Fallback: extract from URL
        if ($this->google_drive_url && preg_match('/[?&]id=([^&]+)/', $this->google_drive_url, $m)) {
            return $m[1];
        }
        return null;
    }
}
```

### Order Model

```php
class Order extends Model
{
    protected $fillable = [
        'gallery_id', 'client_name', 'client_email', 'selected_picture_ids',
    ];

    protected $casts = [
        'selected_picture_ids' => 'array',
    ];

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    public function getSelectedPicturesAttribute()
    {
        return Picture::whereIn('id', $this->selected_picture_ids ?? [])->get();
    }

    public function getSelectedCountAttribute(): int
    {
        return count($this->selected_picture_ids ?? []);
    }

    public function toExportArray(): array
    {
        return [
            'order_id' => $this->id,
            'local_gallery_id' => $this->gallery->local_gallery_id,
            'gallery_name' => $this->gallery->name,
            'client_name' => $this->client_name,
            'client_email' => $this->client_email,
            'selected_pictures' => $this->selectedPictures->map(fn($p) => [
                'filename' => $p->original_filename,
            ])->toArray(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
```

---

## Services

### GoogleDriveService

```php
class GoogleDriveService
{
    private GoogleClient $client;
    private GoogleDrive $driveService;
    private User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->client = $this->createGoogleClient();
        $this->driveService = new GoogleDrive($this->client);
    }

    public function uploadFile(string $fileData, string $filename, ?string $folderId = null): array
    {
        $content = base64_decode($fileData);
        $mimeType = $this->getMimeType($filename);

        $fileMetadata = new DriveFile(['name' => $filename]);
        if ($folderId) {
            $fileMetadata->setParents([$folderId]);
        }

        $file = $this->driveService->files->create($fileMetadata, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id, webViewLink, webContentLink',
        ]);

        $this->makeFilePublic($file->getId());

        return [
            'file_id' => $file->getId(),
            'url' => 'https://drive.usercontent.google.com/download?id=' . $file->getId() . '&export=view',
        ];
    }

    public function makeFilePublic(string $fileId): bool
    {
        $permission = new Permission(['type' => 'anyone', 'role' => 'reader']);
        $this->driveService->permissions->create($fileId, $permission);
        return true;
    }
}
```

### RabbitMQService

```php
class RabbitMQService
{
    private ?AMQPStreamConnection $connection = null;
    private ?AMQPChannel $channel = null;

    public function rpcImageFetch(string $fileId): ?array
    {
        $correlationId = uniqid('', true);
        $callbackQueue = $this->declareCallbackQueue();

        $this->getChannel()->basic_publish(
            new AMQPMessage(json_encode(['file_id' => $fileId]), [
                'correlation_id' => $correlationId,
                'reply_to' => $callbackQueue,
            ]),
            '',
            config('rabbitmq.queues.image_fetch')
        );

        $response = null;
        $this->getChannel()->basic_consume($callbackQueue, '', false, true, false, false,
            function ($msg) use ($correlationId, &$response) {
                if ($msg->get('correlation_id') === $correlationId) {
                    $response = json_decode($msg->body, true);
                }
            }
        );

        $timeout = config('rabbitmq.rpc.timeout', 30);
        $start = time();
        while (!$response && (time() - $start) < $timeout) {
            $this->getChannel()->wait(null, false, 1);
        }

        return $response;
    }
}
```

---

## Middleware

### ApiTokenAuth

```php
class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['error' => 'Token required'], 401);
        }

        $hashedToken = hash('sha256', $token);
        $user = User::where('api_token', $hashedToken)->first();

        if (!$user) {
            return response()->json(['error' => 'Invalid token'], 401);
        }

        if (!$user->isGoogleConnected()) {
            return response()->json(['error' => 'Google Drive not connected'], 403);
        }

        Auth::login($user);
        return $next($request);
    }
}
```

### EnsureGoogleConnected

```php
class EnsureGoogleConnected
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::user()?->isGoogleConnected()) {
            return redirect()->route('google.connect')
                ->with('warning', 'Please connect your Google account first.');
        }
        return $next($request);
    }
}
```

---

## Views & Frontend

### Layout Structure

```
layouts/
├── app.blade.php      # Authenticated users (sidebar + header)
├── auth.blade.php     # Login/register (centered card)
└── public.blade.php   # Public gallery (minimal)
```

### Component Include

```blade
{{-- layouts/app.blade.php --}}
<div class="app-layout">
    <div class="sidebar-overlay"></div>
    @include('components.sidebar')

    <div class="app-main">
        @include('components.header')
        <main class="app-content">
            @yield('content')
        </main>
    </div>
</div>
```

---

## JavaScript Architecture

### File Overview

| File | Class | Purpose |
|------|-------|---------|
| `app.js` | - | Utilities, sidebar toggle, flash messages |
| `gallery-selection.js` | `GallerySelection` | Photo selection on public gallery |
| `lightbox.js` | `Lightbox` | Full-screen image viewer |
| `google-image-loader.js` | `GoogleImageLoader` | Async image loading from Google Drive |
| `image-cache-service.js` | `ImageCacheService` | IndexedDB persistent cache |

### GoogleImageLoader

```javascript
class GoogleImageLoader {
    constructor(options = {}) {
        this.selector = options.selector || '.gallery-item-image[data-google-image-id]';
        this.concurrency = options.concurrency || 6;
        this.apiKey = options.apiKey;
        this.queue = [];
        this.loadedImages = new Map();
        this.cacheService = window.imageCacheService;
    }

    async loadImage(item) {
        const { img, imageId } = item;

        // 1. Memory cache
        if (this.loadedImages.has(imageId)) {
            this.applyImageToElement(img, this.loadedImages.get(imageId), imageId);
            return;
        }

        // 2. IndexedDB cache
        const cached = await this.getFromIndexedDB(imageId);
        if (cached) {
            const blobUrl = ImageCacheService.base64ToBlobUrl(cached.data, cached.contentType);
            this.loadedImages.set(imageId, blobUrl);
            this.applyImageToElement(img, blobUrl, imageId);
            return;
        }

        // 3. Google Drive API
        await this.fetchFromGoogleApi(item);
    }

    buildApiUrl(fileId) {
        return `https://www.googleapis.com/drive/v3/files/${fileId}?alt=media&key=${this.apiKey}`;
    }
}
```

---

## SCSS Architecture

### File Structure

```
css/
├── app.scss              # Main entry - imports all
├── _variables.scss       # Design tokens
├── _mixins.scss          # Utility mixins
├── _base.scss            # Reset, typography
├── components/
│   ├── _header.scss
│   ├── _sidebar.scss
│   ├── _gallery-grid.scss
│   └── _lightbox.scss
├── layouts/
│   ├── _app.scss
│   ├── _auth.scss
│   └── _public.scss
└── pages/
    ├── _dashboard.scss
    ├── _galleries.scss
    ├── _orders.scss
    └── _profile.scss
```

### Design Tokens (`_variables.scss`)

```scss
// Colors
$color-primary: #2563eb;
$color-secondary: #64748b;
$color-success: #22c55e;
$color-warning: #f59e0b;
$color-danger: #ef4444;

// Gray Scale
$color-gray-50: #f8fafc;
$color-gray-100: #f1f5f9;
// ... 200-800
$color-gray-900: #0f172a;

// Typography
$font-family-sans: 'Inter', system-ui, sans-serif;
$font-size-base: 1rem;
$font-size-sm: 0.875rem;
$font-size-lg: 1.125rem;

// Spacing (4px increments)
$spacing-1: 0.25rem;  // 4px
$spacing-2: 0.5rem;   // 8px
$spacing-4: 1rem;     // 16px
$spacing-6: 1.5rem;   // 24px

// Breakpoints
$breakpoint-sm: 640px;
$breakpoint-md: 768px;
$breakpoint-lg: 1024px;
$breakpoint-xl: 1280px;
```

---

## Console Commands

### RabbitMQ Image Worker

```bash
php artisan rabbitmq:image-worker
```

Consumes `image_fetch_queue`:
1. Receives file ID
2. Fetches from Google Drive
3. Caches in Redis (1 year)
4. Returns base64 image

### RabbitMQ Upload Worker

```bash
php artisan rabbitmq:upload-worker
```

Consumes `image_upload_queue`:
1. Receives image data
2. Uploads to Google Drive
3. Creates Picture record
4. Acknowledges message

---

## Testing

### Running Tests

```bash
# All tests
php artisan test

# Specific test
php artisan test --filter=GalleryTest

# With coverage
php artisan test --coverage
```

### Test Structure

```
tests/
├── Feature/
│   ├── AuthTest.php
│   ├── GalleryTest.php
│   └── OrderTest.php
└── Unit/
    ├── GalleryServiceTest.php
    └── OrderModelTest.php
```

---

## Development Workflow

### Setup

```bash
# Clone and install
git clone <repo>
cd fotobook/web

# Install dependencies
composer install
npm install

# Environment
cp .env.example .env
php artisan key:generate

# Database
php artisan migrate

# Build assets
npm run dev  # Development with HMR
npm run build  # Production build
```

### Daily Development

```bash
# Start services
docker compose --profile dev up -d

# Watch assets
npm run dev

# Run tests
php artisan test

# Clear caches
php artisan cache:clear
php artisan config:clear
```

---

*Last updated: December 2024*
