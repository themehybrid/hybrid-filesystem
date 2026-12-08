# Change Log

You can see the changes made via the [commit log](https://github.com/themehybrid/hybrid-filesystem/commits/master) for the latest release.

## [2.0.0] - unreleased

### Breaking

- **PHP 8.3 is the minimum version.**
  - **You'll notice:** Composer refuses to install on PHP 8.2.
  - **Fix:** run PHP 8.3 or newer.
  - **Why:** Laravel 13, which this release tracks, requires PHP 8.3.
- **A closure passed to `FilesystemManager::extend()` now runs bound to the
  manager.**
  - **You'll notice:** inside the closure, `$this` is the manager, not the class
    that called `extend()`.
  - **Fix:** pass the values the closure needs with `use ( ... )`, or make it a
    `static` closure.
  - **Why:** Laravel 13 binds custom driver closures to the manager so they can
    call its protected methods.

### Added

- add a `read-through` disk driver (`ReadThroughFilesystem`,
  `ReadThroughFilesystemAdapter`)
- local disks accept `lazy_root_creation`; FTP and SFTP disks accept
  `detect_mime_type_using_path`

### Changed

- sync with https://github.com/laravel/framework/releases/tag/v13.45.0
- requires hybrid-contracts ^3.0, hybrid-core ^8.0 and hybrid-tools ^3.0
- `Filesystem::exists()` and `isFile()` return `false` for a `phar://` path
  outside the running Phar archive
- a driver name is turned into its create method with `Str::studly()`, so
  `my-driver` calls `createMyDriverDriver()`

## [1.0.4] - 2026-06-03

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v12.58.0
- sync with https://github.com/illuminate/filesystem/releases/tag/v12.58.0
- Update copyright date
- lint php
- Requires PHP 8.2 as minimum version

## [1.0.3] - 2024-08-01

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v11.18.1
- sync with https://github.com/illuminate/filesystem/releases/tag/v11.18.1
- Update copyright date
- lint php
- lint composer.json

## [1.0.1] - 2023-11-07

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v10.25.1
- sync with https://github.com/illuminate/filesystem/releases/tag/v10.25.2

## [1.0.0] - 2023-08-23

## [1.0.0-alpha.3] - 2023-08-02

### Changed

- lint php files
- replace references to urls from http to https
- downgrade php version req from 8.1 -> 8.0

## [1.0.0-alpha.2] - 2023-06-13

### Updated

- composer symfony/finder accept v5 or v6, to provide PHP v7.4 compatibility

## [1.0.0-alpha.1] - 2023-02-01

### Added

- Launch.  Everything's new!
