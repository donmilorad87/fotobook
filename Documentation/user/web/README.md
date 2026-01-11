# Fotobook Web Application - User Guide

## Table of Contents

1. [Overview](#overview)
2. [Getting Started](#getting-started)
3. [Dashboard](#dashboard)
4. [Managing Galleries](#managing-galleries)
5. [Managing Orders](#managing-orders)
6. [Profile Settings](#profile-settings)
7. [Public Gallery (Client View)](#public-gallery-client-view)
8. [Troubleshooting](#troubleshooting)

---

## Overview

Fotobook is a professional photo selection platform designed for photographers. The web application serves as your central hub for:

- Viewing galleries uploaded from the desktop app
- Sharing galleries with clients via unique links
- Managing client photo selections (orders)
- Exporting orders for processing

```
┌─────────────────────────────────────────────────────────────┐
│                     FOTOBOOK WEB APP                        │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌─────────┐    ┌─────────────┐    ┌─────────────────┐     │
│  │ Desktop │───▶│  Web Server │───▶│  Google Drive   │     │
│  │   App   │    │  (Laravel)  │    │   (Storage)     │     │
│  └─────────┘    └──────┬──────┘    └─────────────────┘     │
│                        │                                    │
│                        ▼                                    │
│               ┌─────────────────┐                          │
│               │  Client Browser │                          │
│               │  (Photo Select) │                          │
│               └─────────────────┘                          │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## Getting Started

### 1. Create an Account

1. Navigate to the Fotobook web application
2. Click **"Register"** on the login page
3. Enter your details:
   - Full Name
   - Email Address
   - Password (minimum 8 characters)
4. Click **"Create Account"**

### 2. Connect Google Drive

After registration, you must connect your Google account to store photos:

1. You'll be redirected to the **"Connect Google"** page
2. Click **"Connect Google Account"**
3. Sign in with your Google account
4. Grant Fotobook permission to:
   - View and manage files created by this app
5. You'll be redirected to the Dashboard

```
┌─────────────────────────────────────────┐
│         Connect Google Drive            │
├─────────────────────────────────────────┤
│                                         │
│  Fotobook needs access to Google Drive  │
│  to store your gallery photos.          │
│                                         │
│  ┌─────────────────────────────────┐   │
│  │   Connect Google Account        │   │
│  └─────────────────────────────────┘   │
│                                         │
│  Your photos will be stored in a        │
│  "fotobook" folder in your Drive.       │
│                                         │
└─────────────────────────────────────────┘
```

### 3. Download Desktop App

To upload galleries, you need the desktop application:

1. Go to **Download** in the sidebar
2. Select your operating system:
   - Windows
   - macOS
   - Linux
3. Download and install the application
4. Log in with your Fotobook credentials

---

## Dashboard

The dashboard provides an overview of your account:

```
┌─────────────────────────────────────────────────────────────┐
│  Dashboard                                                  │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │  Galleries   │  │   Orders     │  │   Photos     │      │
│  │      12      │  │      45      │  │    1,234     │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
│                                                             │
│  Recent Galleries                              [View All]   │
│  ┌────────────────────────────────────────────────────┐    │
│  │ ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐   │    │
│  │ │ Wedding │ │ Portrait│ │ Event   │ │ Product │   │    │
│  │ │ 2024    │ │ Session │ │ Photos  │ │ Shoot   │   │    │
│  │ │ 150 pics│ │ 45 pics │ │ 89 pics │ │ 34 pics │   │    │
│  │ └─────────┘ └─────────┘ └─────────┘ └─────────┘   │    │
│  └────────────────────────────────────────────────────┘    │
│                                                             │
│  Recent Orders                                 [View All]   │
│  ┌────────────────────────────────────────────────────┐    │
│  │ Client          Gallery        Photos    Date      │    │
│  │ Jane Smith      Wedding 2024   25        Dec 28    │    │
│  │ John Doe        Portrait       12        Dec 27    │    │
│  └────────────────────────────────────────────────────┘    │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Statistics Cards

| Card | Description |
|------|-------------|
| **Galleries** | Total number of galleries you've uploaded |
| **Orders** | Total client selections received |
| **Photos** | Total photos across all galleries |

---

## Managing Galleries

### Viewing All Galleries

1. Click **"Galleries"** in the sidebar
2. Browse your galleries in a grid view
3. Each card shows:
   - Cover image
   - Gallery name
   - Photo count
   - Order count

### Gallery Details

Click on a gallery to view:

```
┌─────────────────────────────────────────────────────────────┐
│  Wedding 2024                                               │
│  150 photos • 3 orders • Created Dec 15, 2024              │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Share this link with your clients:                         │
│  ┌─────────────────────────────────────────────────────┐   │
│  │ https://fotobook.com/gallery/wedding-2024-abc123    │   │
│  │                                    [Copy Link]      │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  Photos (150)                                               │
│  ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐          │
│  │     │ │     │ │     │ │     │ │     │ │     │          │
│  │ IMG │ │ IMG │ │ IMG │ │ IMG │ │ IMG │ │ IMG │          │
│  │ 001 │ │ 002 │ │ 003 │ │ 004 │ │ 005 │ │ 006 │          │
│  └─────┘ └─────┘ └─────┘ └─────┘ └─────┘ └─────┘          │
│                                                             │
│  Orders (3)                                                 │
│  ┌────────────────────────────────────────────────────┐    │
│  │ Client          Selected    Date        Actions    │    │
│  │ Jane Smith      25 photos   Dec 28      View Export│    │
│  │ John Doe        18 photos   Dec 26      View Export│    │
│  └────────────────────────────────────────────────────┘    │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Sharing a Gallery

1. Open the gallery
2. Copy the unique share link
3. Send the link to your client via email/message
4. Client can view and select photos without logging in

### Deleting a Gallery

1. Open the gallery
2. Click **"Delete"** button
3. Confirm deletion
4. **Warning**: This permanently removes the gallery and all orders

---

## Managing Orders

### Viewing All Orders

1. Click **"Orders"** in the sidebar
2. View all client selections in a table

```
┌─────────────────────────────────────────────────────────────┐
│  Orders                                                     │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌────────────────────────────────────────────────────┐    │
│  │ Client        Gallery        Photos   Date    Act  │    │
│  ├────────────────────────────────────────────────────┤    │
│  │ Jane Smith    Wedding 2024   25       Dec 28  View │    │
│  │ john@mail.com                                      │    │
│  ├────────────────────────────────────────────────────┤    │
│  │ John Doe      Portrait       12       Dec 27  View │    │
│  │ jane@mail.com                                      │    │
│  └────────────────────────────────────────────────────┘    │
│                                                             │
│  Showing 1-10 of 45               [< 1 2 3 4 5 >]          │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Order Details

Click **"View"** to see order details:

- Client name and email
- Gallery information
- Thumbnail grid of selected photos
- List of selected filenames
- Export options

### Exporting Orders

1. Open the order
2. Click **"Export JSON"**
3. A JSON file downloads with:

```json
{
  "order_id": 1,
  "gallery_name": "Wedding 2024",
  "client_name": "Jane Smith",
  "client_email": "jane@example.com",
  "selected_pictures": [
    {"filename": "IMG_001.jpg"},
    {"filename": "IMG_042.jpg"},
    {"filename": "IMG_089.jpg"}
  ],
  "created_at": "2024-12-28T10:30:00Z"
}
```

4. Use this JSON in the desktop app to create a ZIP of selected photos

---

## Profile Settings

### Accessing Profile

1. Click **"Profile"** in the sidebar
2. View and edit your settings

### Available Settings

| Setting | Description |
|---------|-------------|
| **Name** | Your display name |
| **Email** | Your login email (cannot change) |
| **Password** | Update your password |
| **Google Account** | View connected Google account |

### Disconnecting Google

1. Go to Profile
2. Click **"Disconnect Google"**
3. **Warning**: You won't be able to view galleries until reconnected

---

## Public Gallery (Client View)

When clients visit your gallery link, they see:

```
┌─────────────────────────────────────────────────────────────┐
│  Fotobook                                                   │
│  Wedding 2024                                               │
│  by John Photographer • 150 photos                          │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐          │
│  │ [✓] │ │     │ │ [✓] │ │     │ │     │ │ [✓] │          │
│  │     │ │     │ │     │ │     │ │     │ │     │          │
│  │  1  │ │  2  │ │  3  │ │  4  │ │  5  │ │  6  │          │
│  └─────┘ └─────┘ └─────┘ └─────┘ └─────┘ └─────┘          │
│                                                             │
│  ... more photos ...                                        │
│                                                             │
├─────────────────────────────────────────────────────────────┤
│  3 photos selected        [Clear Selection] [Submit]        │
└─────────────────────────────────────────────────────────────┘
```

### Client Features

1. **Click photo** - Open in full-screen lightbox
2. **Click checkbox** - Select/deselect photo
3. **Keyboard shortcuts** (in lightbox):
   - **Arrow keys** - Navigate photos
   - **Space** - Toggle selection
   - **Escape** - Close lightbox
4. **Submit Selection** - Enter name/email and submit

### After Submission

- Client sees confirmation message
- You receive the order in your Orders list
- Client can continue selecting (creates new order)

---

## Troubleshooting

### Images Not Loading

**Symptom**: Photos show loading spinner or error icon

**Solutions**:
1. Refresh the page
2. Clear browser cache (Ctrl+Shift+R)
3. Check your internet connection
4. Verify Google Drive is connected

### Cannot Connect Google

**Symptom**: Google connection fails or redirects

**Solutions**:
1. Try a different browser
2. Clear cookies for Google accounts
3. Ensure pop-ups are allowed
4. Try incognito/private mode

### Gallery Link Not Working

**Symptom**: Client reports "Gallery not found"

**Solutions**:
1. Verify the link is complete (no truncation)
2. Check gallery wasn't deleted
3. Generate a new link if needed

### Slow Loading

**Symptom**: Dashboard/galleries load slowly

**Solutions**:
1. Large galleries may take time to load thumbnails
2. Images are cached after first load
3. Check your internet connection speed

---

## Keyboard Shortcuts

| Shortcut | Action | Context |
|----------|--------|---------|
| `←` / `→` | Previous/Next photo | Lightbox |
| `Space` | Toggle selection | Lightbox |
| `Escape` | Close lightbox | Lightbox |
| `Enter` | Open selected photo | Gallery grid |

---

## Browser Support

| Browser | Minimum Version |
|---------|-----------------|
| Chrome | 90+ |
| Firefox | 88+ |
| Safari | 14+ |
| Edge | 90+ |

---

## Getting Help

If you encounter issues:

1. Check this documentation
2. Contact support at support@fotobook.com
3. Report bugs at https://github.com/fotobook/issues

---

*Last updated: December 2024*
