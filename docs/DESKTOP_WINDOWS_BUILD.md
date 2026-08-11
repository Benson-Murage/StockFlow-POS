# StockFlowPOS Windows desktop build

The desktop app is a standalone Tauri shell. It bundles PHP and a read-only Laravel payload, then creates the user-owned application data directory, SQLite database, and encryption key on first launch.

## Prerequisites

- Windows 10/11 x64
- Rust stable with the MSVC toolchain
- Node.js 20+
- PHP 8.2+ x64. Set `DESKTOP_PHP_DIR` to the directory containing `php.exe` if it is not installed at the Laragon path used by the local build.

## Build

```powershell
$env:DESKTOP_PHP_DIR = 'C:\laragon\bin\php\php-8.4.23-Win32-vs17-x64'
npm.cmd run desktop:build
```

The Windows installer is written to `src-tauri\target\release\bundle\nsis\StockFlowPOS_1.0.0_x64-setup.exe`.

On first launch the app creates its data in `%APPDATA%\com.stockflow.pos\app` and opens the local installer wizard. The wizard creates the store, security roles, permissions, and the first administrator account in the local SQLite database.
