# Change Log

You can see the changes made via the [commit log](https://github.com/themehybrid/hybrid-filesystem/commits/master) for the latest release.

## [2.0.0-alpha.1] - 2026-12-16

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

- **`Cloud`, `FileNotFoundException` and `LockTimeoutException` move to
  `Hybrid\Filesystem\Contracts`.**
  - **You'll notice:** `Interface "Hybrid\Contracts\Filesystem\Cloud" not found`
    or `Class "Hybrid\Contracts\Filesystem\FileNotFoundException" not found`
    once `hybrid-contracts` 3.0 is installed. The old names were in
    `hybrid-contracts` 2.x. 3.0 drops them with no alias.
    `Hybrid\Contracts\Filesystem\Factory` and
    `Hybrid\Contracts\Filesystem\Filesystem` do not move, and `Cloud` still
    extends `Hybrid\Contracts\Filesystem\Filesystem`.
  - **Fix:** change the import from `Hybrid\Contracts\Filesystem\{name}` to
    `Hybrid\Filesystem\Contracts\{name}`. The class bodies are unchanged.
  - **Why:** `hybrid-contracts` now holds only the contracts Hybrid Core needs
    to boot. A package's own contracts ship with it.

  Before:

  ```php
  use Hybrid\Contracts\Filesystem\FileNotFoundException;
  ```

  After:

  ```php
  use Hybrid\Filesystem\Contracts\FileNotFoundException;
  ```

### Added

- Links to a file that expire. `Hybrid\Filesystem\WordPress\SignedUrl::make( $disk, $path, $expires )`
  returns a REST URL signed with HMAC-SHA256 and WordPress's auth salt.
  `$expires` is an absolute Unix timestamp, such as `time() + HOUR_IN_SECONDS`.
  `SignedUrl::verify()` checks a link.
  Create `new Hybrid\Filesystem\WordPress\FileRoute( $app['filesystem'] )` and
  call its `register()` on `rest_api_init`. It serves the file at
  `hybrid/v1/files/<disk>` (the scoped prefix in a scoped copy) with its MIME
  type, always as a download (`Content-Disposition: attachment`), so an uploaded
  HTML or SVG file cannot run script on the site. The signature covers the
  route namespace, so a link made by one copy of Hybrid is refused by another
  copy on the same site. An expired or changed link
  gets a 403. A missing file, an unknown disk or a path that leaves the disk
  gets a 404. A HEAD request gets the headers and the file size without the
  file being read. The route reads the whole file
  into memory, so use it for documents, not large media.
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
