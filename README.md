# Directory Lister

A lightweight, single-file PHP directory listing / file manager with a modern responsive UI, dark & light theme toggle, live search, and one-click downloads.

![Screenshot](./screenshot.png)
<!-- 👆 Replace "screenshot.png" with your own image path, or add more images below -->
<!-- ![Dark Mode](./screenshot-dark.png) -->
<!-- ![Light Mode](./screenshot-light.png) -->

## ✨ Features

- 📁 Clean, responsive directory listing (Name, Size, Last Modified)
- 🌗 Dark / Light mode toggle
- 🔍 Live search / filter (no page reload)
- ⬇️ One-click direct download for any file (`.zip`, `.exe`, `.apk`, `.msi`, etc.)
- 🔒 `index.php` and `.htaccess` hidden from the listing
- 🧭 Breadcrumb navigation for subfolders
- 🔢 Sortable columns (Name / Size / Date)
- 🛡️ Path traversal protection
- 📱 Mobile friendly

## 📦 Requirements

- PHP 7.4+ (tested on PHP 8.4)
- Apache with `mod_rewrite` (for `.htaccess`) or equivalent Nginx rules

## 🚀 Installation

1. Copy `index.php` and `.htaccess` into the folder you want to list.
2. Make sure the web server has read permission on that folder.
3. Open the folder URL in your browser — that's it.

```

your-folder/
├── index.php
├── .htaccess
├── your-files-and-folders...

```

## 🖥️ Usage

- Upload files/folders into the root directory via your control panel (cPanel/FTP/etc).
- Users can browse, search, and download files directly from the frontend.
- Click any folder to navigate into it; click any file to download it instantly.

## ⚙️ Configuration

Open `index.php` and adjust the following at the top of the file if needed:

```php
define('ROOT_DIR', __DIR__);       // Root directory to list
define('SITE_TITLE', 'Index of'); // Header title
```

## 📸 Screenshots

| Dark Mode | Light Mode |
|---|---|
| ![Dark](./screenshot-dark.png) | ![Light](./screenshot-light.png) |

<!-- Add more screenshots/gifs above as needed -->

## 📄 License

GPL v3 © [Abir Siddiky](https://abirsiddiky.com)
