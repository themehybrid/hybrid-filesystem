# Hybrid Filesystem

The Filesystem package for Hybrid Core. It is a port of Laravel's `illuminate/filesystem`: the `Filesystem` class, the `FilesystemManager` and the disk drivers. It also adds links to a file that expire, served through the WordPress REST API.

## Requirements

* PHP 8.3+.
* [Composer](https://getcomposer.org/) for managing PHP dependencies.

## Usage

### Links to a file that expire

Use a signed link to give one person access to a private file for a short time. The file stays on a disk you configured under `filesystems.disks`. The link works without a login.

Register the route on `rest_api_init`:

```php
use Hybrid\Filesystem\WordPress\FileRoute;

$route = new FileRoute( $app['filesystem'] );

add_action( 'rest_api_init', [ $route, 'register' ] );
```

Make a link. `$expires` is an absolute Unix timestamp, not a number of seconds:

```php
use Hybrid\Filesystem\WordPress\SignedUrl;

$url = SignedUrl::make( 'local', 'reports/2026-q4.pdf', time() + HOUR_IN_SECONDS );
```

The link points to `<site>/wp-json/hybrid/v1/files/local`. It carries the `path`, `expires` and `signature` query arguments. Change any one of them and the link stops working.

* The signature is an HMAC-SHA256 hash, keyed with WordPress's auth salt. Only this site can make a valid link.
* A bad or expired link gets a 403 response.
* A missing file, a disk that is not configured and a path that leaves the disk's root get a 404 response.
* A valid link returns the file's raw bytes with its MIME type, `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`.
* The file always downloads (`Content-Disposition: attachment`). A browser never shows it inline, so an uploaded HTML or SVG file cannot run script on your site.

If you ship a scoped copy of Hybrid (a copy with a vendor prefix), the route prefix is the scoped prefix in lower case instead of `hybrid`. Two scoped copies then do not register the same route. `SignedUrl::make()` and `FileRoute` use the same prefix.

To check a link by hand, call `SignedUrl::verify( $disk, $path, $expires, $signature )`. It returns `true` only when the signature matches and `$expires` is not in the past. The signature also covers the route namespace (this copy's `FileRoute::defaultNamespace()` unless you pass another as the fifth argument), so a link made by another copy of Hybrid on the same site does not verify.

#### Limits

* `FileRoute` reads the whole file into memory. Use it for documents. Serve large media through the web server.
* Anyone who has the link can use it until it expires. Keep the lifetime short.
* You cannot revoke one link early. Changing the WordPress auth salt invalidates every link.

## Copyright and License

This project is licensed under the [GNU GPL](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), version 2 or later.

2008&thinsp;&ndash;&thinsp;2026 &copy; [Theme Hybrid](https://themehybrid.com).

## Third-Party Licenses

Hybrid Filesystem utilizes code from the illuminate/filesystem package.

Repository: <https://github.com/illuminate/filesystem>

License: MIT License - <https://opensource.org/licenses/MIT>

Copyright (c) Taylor Otwell
