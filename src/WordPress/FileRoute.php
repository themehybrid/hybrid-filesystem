<?php

namespace Hybrid\Filesystem\WordPress;

use Hybrid\Filesystem\FilesystemManager;
use InvalidArgumentException;
use League\Flysystem\PathTraversalDetected;
use WP_Error;
use WP_HTTP_Response;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Serves a file from a disk to anyone holding a link made by SignedUrl:
 * GET `<prefix>/v1/files/<disk>?path=...&expires=...&signature=...`.
 */
class FileRoute {

    /**
     * The REST namespace, such as `hybrid/v1`.
     *
     * @var string
     */
    protected $namespace;

    /**
     * Create the route.
     *
     * @param \Hybrid\Filesystem\FilesystemManager $files
     * @param string|null                          $namespace
     */
    public function __construct( protected FilesystemManager $files, ?string $namespace = null ) {
        $this->namespace = $namespace ?? static::defaultNamespace();
    }

    /**
     * The REST namespace of this copy of Hybrid: `hybrid/v1`, or the scoped
     * vendor prefix, so two scoped copies do not register the same route.
     *
     * @return string
     */
    public static function defaultNamespace() {
        // Count segments: php-scoper rewrites a class-like suffix literal, so substr() on one breaks.
        $prefix = implode( '\\', array_slice( explode( '\\', static::class ), 0, -3 ) );

        return strtolower( str_replace( '\\', '_', $prefix ) ) . '/v1';
    }

    /**
     * Register the route. Call it on `rest_api_init`.
     *
     * @return void
     */
    public function register() {
        register_rest_route( $this->namespace, '/files/(?P<disk>[\w-]+)', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [ $this, 'handle' ],
            // The signature is the permission check; handle() verifies it.
            'permission_callback' => '__return_true',
            'args'                => [
                'path'      => [
                    'type'     => 'string',
                    'required' => true,
                ],
                'expires'   => [
                    'type'     => 'integer',
                    'required' => true,
                ],
                'signature' => [
                    'type'     => 'string',
                    'required' => true,
                ],
            ],
        ] );

        add_filter( 'rest_pre_serve_request', [ $this, 'serve' ], 10, 4 );
    }

    /**
     * Check the link and return the file.
     *
     * @param \WP_REST_Request $request
     *
     * @return \WP_REST_Response|\WP_Error
     */
    public function handle( WP_REST_Request $request ) {
        $disk = (string) $request['disk'];
        $path = (string) $request['path'];

        if ( ! SignedUrl::verify( $disk, $path, (int) $request['expires'], (string) $request['signature'], $this->namespace ) ) {
            return new WP_Error( 'hybrid_file_forbidden', __( 'This link is invalid or has expired.' ), [ 'status' => 403 ] );
        }

        try {
            $filesystem = $this->files->disk( $disk );

            if ( ! $filesystem->fileExists( $path ) ) {
                return $this->notFound();
            }

            // HEAD asks about the file without downloading it: give its size, skip reading it.
            $head = 'HEAD' === $request->get_method();

            // shortcut: reads the whole file into memory; fine for documents, serve
            // large media through the web server instead.
            $contents = $head ? '' : $filesystem->get( $path );
            $length   = $head ? $filesystem->size( $path ) : strlen( $contents );
            $mime     = $filesystem->mimeType( $path ) ?: 'application/octet-stream';
        } catch ( InvalidArgumentException | PathTraversalDetected ) {
            return $this->notFound();
        }

        return new WP_REST_Response( $contents, 200, [
            'Content-Type'           => $mime,
            'Content-Length'         => (string) $length,
            // Always a download: an uploaded .html or .svg shown inline would run script on the site.
            'Content-Disposition'    => 'attachment; filename="' . preg_replace( '/["\\\\\x00-\x1F\x7F]/', '', basename( $path ) ) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ] );
    }

    /**
     * Send this route's file as raw bytes instead of JSON.
     *
     * WordPress has already sent the status and the response headers when this
     * filter runs.
     *
     * @param bool              $served
     * @param \WP_HTTP_Response $result
     * @param \WP_REST_Request  $request
     * @param \WP_REST_Server   $server
     *
     * @return bool
     */
    public function serve( $served, $result, $request, $server ) {
        if ( $served || ! $result instanceof WP_HTTP_Response || 200 !== $result->get_status() ) {
            return $served;
        }

        if (
            ! $result instanceof WP_REST_Response
            || $result->get_matched_route() !== '/' . $this->namespace . '/files/(?P<disk>[\w-]+)'
        ) {
            return $served;
        }

        // WordPress has sent the headers; a HEAD response ends there.
        if ( 'HEAD' !== $request->get_method() ) {
            echo $result->get_data(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw file bytes.
        }

        return true;
    }

    /**
     * The 404 error.
     *
     * @return \WP_Error
     */
    protected function notFound() {
        return new WP_Error( 'hybrid_file_not_found', __( 'File not found.' ), [ 'status' => 404 ] );
    }

}
