<?php

namespace Hybrid\Filesystem\WordPress;

/**
 * Builds and checks links to a file on a disk that expire, served by FileRoute.
 *
 * The signature is an HMAC-SHA256 over the disk, expiry and path, keyed with
 * WordPress's auth salt, so only this site can make a valid link.
 */
class SignedUrl {

    /**
     * Build a signed REST URL for a file.
     *
     * @param string $disk    The disk name from `filesystems.disks`.
     * @param string $path    The file path on that disk.
     * @param int    $expires Unix timestamp after which the link stops working.
     */
    public static function make( string $disk, string $path, int $expires ): string {
        return add_query_arg( [
            'path'      => rawurlencode( $path ),
            'expires'   => $expires,
            'signature' => static::signature( $disk, $path, $expires ),
        ], rest_url( FileRoute::defaultNamespace() . '/files/' . $disk ) );
    }

    /**
     * The signature for a disk, path and expiry, tied to one route namespace.
     *
     * @param string      $disk
     * @param string      $path
     * @param int         $expires
     * @param string|null $namespace The route namespace; defaults to this copy's.
     */
    public static function signature( string $disk, string $path, int $expires, ?string $namespace = null ): string {
        // The route namespace ties the link to this copy of Hybrid: scoped copies share the salt.
        $namespace ??= FileRoute::defaultNamespace();

        // The path goes last: the namespace and disk name have no "|" and the expiry
        // is a number, so no two inputs give the same string.
        return hash_hmac( 'sha256', $namespace . '|' . $disk . '|' . $expires . '|' . $path, wp_salt( 'auth' ) );
    }

    /**
     * Whether a signature is valid for the disk, path and expiry, and has not expired.
     *
     * @param string      $disk
     * @param string      $path
     * @param int         $expires
     * @param string      $signature
     * @param string|null $namespace The namespace of the route that received the link.
     */
    public static function verify(
        string $disk,
        string $path,
        int $expires,
        string $signature,
        ?string $namespace = null
    ): bool {
        return $expires >= time()
            && hash_equals( static::signature( $disk, $path, $expires, $namespace ), $signature );
    }

}
