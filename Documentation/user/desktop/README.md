# Fotobook Desktop Application - User Guide

## Table of Contents

1. [Overview](#overview)
2. [Installation](#installation)
3. [Getting Started](#getting-started)
4. [Importing Galleries](#importing-galleries)
5. [Managing Galleries](#managing-galleries)
6. [Uploading to Web](#uploading-to-web)
7. [Processing Orders](#processing-orders)
8. [Troubleshooting](#troubleshooting)

---

## Overview

The Fotobook Desktop Application is your primary tool for:

- Importing photo galleries from your computer
- Uploading galleries to the web server
- Processing client orders into ZIP files
- Managing your local gallery library

```
┌─────────────────────────────────────────────────────────────┐
│                  FOTOBOOK DESKTOP APP                       │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│   ┌─────────────┐         ┌─────────────────┐              │
│   │   Local     │         │   Web Server    │              │
│   │   Folders   │────────▶│   (Laravel)     │              │
│   │   (Photos)  │ Upload  │                 │              │
│   └─────────────┘         └────────┬────────┘              │
│                                    │                        │
│   ┌─────────────┐                  │                        │
│   │   Order     │         ┌────────▼────────┐              │
│   │   JSON      │◀────────│  Google Drive   │              │
│   │   Files     │ Export  │   (Storage)     │              │
│   └──────┬──────┘         └─────────────────┘              │
│          │                                                  │
│          ▼                                                  │
│   ┌─────────────┐                                          │
│   │  ZIP File   │                                          │
│   │  (Selected  │                                          │
│   │   Photos)   │                                          │
│   └─────────────┘                                          │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## Installation

### System Requirements

| Platform | Minimum Requirements |
|----------|---------------------|
| **Windows** | Windows 10 64-bit or later |
| **macOS** | macOS 10.14 (Mojave) or later |
| **Linux** | Ubuntu 20.04+ / Fedora 34+ |

### Download

1. Log in to the Fotobook web application
2. Go to **Download** in the sidebar
3. Select your operating system
4. Download the installer

### Installation by Platform

#### Windows
1. Run `fotobook-setup.exe`
2. Follow the installation wizard
3. Launch from Start Menu or Desktop shortcut

#### macOS
1. Open `Fotobook.dmg`
2. Drag Fotobook to Applications folder
3. Right-click → Open (first launch only, to bypass Gatekeeper)

#### Linux
1. Extract `fotobook-linux.tar.gz`
2. Run `./fotobook` or create desktop entry
3. Or use AppImage: `chmod +x Fotobook.AppImage && ./Fotobook.AppImage`

---

## Getting Started

### First Launch

```
┌─────────────────────────────────────────────────────────────┐
│                                                             │
│                       FOTOBOOK                              │
│                                                             │
│              Professional Photo Selection                   │
│                                                             │
│         ┌─────────────────────────────────┐                │
│         │  Email                          │                │
│         │  photographer@email.com         │                │
│         └─────────────────────────────────┘                │
│                                                             │
│         ┌─────────────────────────────────┐                │
│         │  Password                       │                │
│         │  ••••••••••••                   │                │
│         └─────────────────────────────────┘                │
│                                                             │
│              ┌─────────────────────┐                       │
│              │       Log In        │                       │
│              └─────────────────────┘                       │
│                                                             │
│         Don't have an account? Register at                  │
│         fotobook.com                                        │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

1. Enter your Fotobook account credentials
2. Click **Log In**
3. Your session persists until you log out

### Main Interface

```
┌─────────────────────────────────────────────────────────────┐
│  FOTOBOOK                                         [Logout]  │
├───────────────┬─────────────────────────────────────────────┤
│               │                                             │
│  GALLERIES    │   Your Galleries                            │
│               │                                             │
│  ┌─────────┐  │   ┌─────────────────────────────────────┐  │
│  │ Wedding │  │   │                                     │  │
│  │ 2024    │  │   │    Select a gallery to view         │  │
│  │ 150 ✓   │  │   │    or import a new one              │  │
│  └─────────┘  │   │                                     │  │
│               │   │    ┌───────────────────────────┐    │  │
│  ┌─────────┐  │   │    │    Import New Gallery     │    │  │
│  │ Portrait│  │   │    └───────────────────────────┘    │  │
│  │ Session │  │   │                                     │  │
│  │ 45      │  │   │    ┌───────────────────────────┐    │  │
│  └─────────┘  │   │    │    Process Order          │    │  │
│               │   │    └───────────────────────────┘    │  │
│  ┌─────────┐  │   │                                     │  │
│  │ Event   │  │   └─────────────────────────────────────┘  │
│  │ Photos  │  │                                             │
│  │ 89      │  │                                             │
│  └─────────┘  │                                             │
│               │                                             │
│ [+ Import]    │                                             │
│ [📦 Process]  │                                             │
│               │                                             │
└───────────────┴─────────────────────────────────────────────┘

Legend:
✓ = Uploaded to web
Number = Photo count
```

---

## Importing Galleries

### Method 1: Import Button

1. Click **"Import New Gallery"** or **"+ Import"** in sidebar
2. Select a folder containing photos
3. Enter a gallery name
4. Click **"Create Gallery"**

### Method 2: Drag and Drop

1. Drag a folder from your file manager
2. Drop it onto the application window
3. Enter a gallery name
4. Click **"Create Gallery"**

```
┌─────────────────────────────────────────────────────────────┐
│  Import New Gallery                                         │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │                                                     │   │
│  │                                                     │   │
│  │         Drag & Drop a Folder Here                  │   │
│  │                                                     │   │
│  │                    or                              │   │
│  │                                                     │   │
│  │              [Browse Folder]                       │   │
│  │                                                     │   │
│  │                                                     │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  Gallery Name:                                              │
│  ┌─────────────────────────────────────────────────────┐   │
│  │ Wedding Smith-Johnson 2024                          │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  Found: 150 images                                          │
│                                                             │
│  Preview:                                                   │
│  ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐                  │
│  │ IMG │ │ IMG │ │ IMG │ │ IMG │ │ IMG │  ...             │
│  │ 001 │ │ 002 │ │ 003 │ │ 004 │ │ 005 │                  │
│  └─────┘ └─────┘ └─────┘ └─────┘ └─────┘                  │
│                                                             │
│              [Cancel]    [Create Gallery]                   │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Supported Image Formats

| Format | Extension |
|--------|-----------|
| JPEG | `.jpg`, `.jpeg` |
| PNG | `.png` |
| GIF | `.gif` |
| WebP | `.webp` |
| BMP | `.bmp` |

### What Happens During Import

1. Scans the selected folder for images
2. Reads image metadata (dimensions, file size)
3. Creates database entries for each image
4. **Original files are never modified or moved**

---

## Managing Galleries

### Gallery List (Sidebar)

Galleries in the sidebar show:
- Gallery name
- Photo count
- Upload status (✓ = uploaded)

### Gallery Detail View

Click a gallery to see:

```
┌─────────────────────────────────────────────────────────────┐
│  Wedding Smith-Johnson 2024                                 │
│  150 photos • /home/user/Photos/Wedding2024                │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Status: Not uploaded                                       │
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │                                                     │   │
│  │  ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐  │   │
│  │  │     │ │     │ │     │ │     │ │     │ │     │  │   │
│  │  │     │ │     │ │     │ │     │ │     │ │     │  │   │
│  │  │     │ │     │ │     │ │     │ │     │ │     │  │   │
│  │  └─────┘ └─────┘ └─────┘ └─────┘ └─────┘ └─────┘  │   │
│  │                                                     │   │
│  │  ... 144 more photos ...                           │   │
│  │                                                     │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  [Add Photos]  [Upload to Web]  [Delete Gallery]           │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Adding More Photos

1. Open a gallery
2. Click **"Add Photos"**
3. Select additional images or folder
4. New photos are added to the gallery

### Removing Photos

1. Click on a photo in the gallery
2. Click **"Remove"** or press Delete
3. **Note**: Only removes from gallery, not from disk

### Deleting a Gallery

1. Select the gallery
2. Click **"Delete Gallery"**
3. Confirm deletion
4. **Important**: This only removes the gallery from Fotobook. Your original photos remain on disk.

---

## Uploading to Web

### Before Uploading

Ensure:
- You're logged in
- Google Drive is connected (on web)
- Internet connection is stable

### Upload Process

1. Select a gallery
2. Click **"Upload to Web"**
3. Wait for upload to complete

```
┌─────────────────────────────────────────────────────────────┐
│  Uploading: Wedding Smith-Johnson 2024                      │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Progress: 45 of 150 photos                                 │
│                                                             │
│  ████████████████░░░░░░░░░░░░░░░░░░░░░░░░░  30%            │
│                                                             │
│  Current: IMG_0045.jpg                                      │
│  Speed: 2.3 MB/s                                            │
│  Remaining: ~5 minutes                                      │
│                                                             │
│                      [Cancel]                               │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### What Happens During Upload

1. Images are compressed (longer side at most 800px, JPEG quality 60)
2. Compressed images sent to web server
3. Web server uploads to Google Drive
4. Original files remain untouched
5. Gallery marked as "uploaded" when complete

### After Upload

- Gallery shows ✓ in sidebar
- Public link available on web dashboard
- Share link with clients

---

## Processing Orders

### Overview

When clients select photos on the web, you can:
1. Export the order as JSON from the web
2. Import JSON into desktop app
3. Create a ZIP file with selected photos

### Step 1: Export Order from Web

1. Log in to web dashboard
2. Go to **Orders**
3. Click **"Export JSON"** on an order
4. Save the JSON file

### Step 2: Process in Desktop App

1. Click **"Process Order"** in desktop app
2. Select the JSON file (or drag & drop)

```
┌─────────────────────────────────────────────────────────────┐
│  Process Order                                              │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │                                                     │   │
│  │         Drag & Drop Order JSON Here                │   │
│  │                                                     │   │
│  │                    or                              │   │
│  │                                                     │   │
│  │              [Select JSON File]                    │   │
│  │                                                     │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Step 3: Review Matches

The app matches filenames from the order to your local gallery:

```
┌─────────────────────────────────────────────────────────────┐
│  Order: Jane Smith - Wedding 2024                           │
│  25 photos selected                                         │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Matched Gallery: Wedding Smith-Johnson 2024                │
│  Match Status: 25 of 25 photos found ✓                     │
│                                                             │
│  ┌─────────────────────────────────────────────────────┐   │
│  │ Filename        Status     Local Path               │   │
│  ├─────────────────────────────────────────────────────┤   │
│  │ IMG_001.jpg     ✓ Found    /home/.../IMG_001.jpg   │   │
│  │ IMG_042.jpg     ✓ Found    /home/.../IMG_042.jpg   │   │
│  │ IMG_089.jpg     ✓ Found    /home/.../IMG_089.jpg   │   │
│  │ ...                                                 │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│              [Cancel]    [Create ZIP]                       │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Step 4: Create ZIP

1. Click **"Create ZIP"**
2. Choose save location
3. ZIP file created with original photos

```
Output: Jane_Smith_Wedding_2024_25_photos.zip
```

### Filename Matching

The app matches files by **exact filename**:

| Order Filename | Local File | Match |
|---------------|------------|-------|
| `IMG_001.jpg` | `IMG_001.jpg` | ✓ Yes |
| `IMG_001.jpg` | `img_001.jpg` | ✗ No (case sensitive) |
| `IMG_001.jpg` | `IMG_001.jpeg` | ✗ No (extension) |

**Tip**: Keep original filenames when importing galleries.

---

## Troubleshooting

### Login Failed

**Symptom**: Cannot log in with correct credentials

**Solutions**:
1. Verify email/password on web first
2. Check internet connection
3. Ensure web server is accessible
4. Check API URL in settings

### Upload Fails

**Symptom**: Upload stops or shows error

**Solutions**:
1. Check internet connection
2. Verify Google Drive is connected on web
3. Try uploading a smaller gallery first
4. Check available Google Drive storage

### Order JSON Not Recognized

**Symptom**: "Invalid order file" error

**Solutions**:
1. Ensure file is valid JSON
2. Export fresh JSON from web
3. Check file isn't corrupted

### Photos Not Matching

**Symptom**: Some photos show "Not Found"

**Solutions**:
1. Verify original folder still exists
2. Check filenames match exactly
3. Ensure photos weren't renamed
4. Re-import gallery if needed

### Application Crashes

**Solutions**:
1. Restart the application
2. Clear app data (see below)
3. Reinstall application
4. Check system requirements

### Clearing App Data

**Warning**: This removes all local galleries (not your photos)

| Platform | Data Location |
|----------|---------------|
| Windows | `%APPDATA%\Fotobook\` |
| macOS | `~/Library/Application Support/Fotobook/` |
| Linux | `~/.local/share/fotobook/` |

Delete the folder to reset the application.

---

## Keyboard Shortcuts

| Shortcut | Action |
|----------|--------|
| `Ctrl+I` / `Cmd+I` | Import gallery |
| `Ctrl+O` / `Cmd+O` | Process order |
| `Delete` | Remove selected photo |
| `Escape` | Close dialog |

---

## Data Storage

### What's Stored Locally

| Data | Location | Purpose |
|------|----------|---------|
| User session | SQLite DB | Login state |
| Gallery metadata | SQLite DB | Names, paths, counts |
| Picture metadata | SQLite DB | Filenames, dimensions |

### What's NOT Stored

- Your actual photos (referenced by path only)
- Passwords (only API token)
- Compressed images (temporary)

---

## Getting Help

1. Check this documentation
2. Visit the web dashboard for status
3. Contact support@fotobook.com
4. Report issues on GitHub

---

*Last updated: December 2024*
