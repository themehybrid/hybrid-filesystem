<?php

use Hybrid\Filesystem\WordPress\SignedUrl;

beforeEach( function () {
    $this->root = qa_fs_temp_dir( 'disk' );
    file_put_contents( $this->root . '/report.txt', 'quarterly numbers' );
    file_put_contents( $this->root . '/other.txt', 'not yours' );

    $this->app = qa_fs_app( $this->root );
} );

it( 'signs a REST URL under this copy of Hybrid', function () {
    // Plain permalinks put the route, URL-encoded, in ?rest_route=.
    $url = urldecode( SignedUrl::make( 'local', 'report.txt', time() + 60 ) );

    expect( $url )->toContain( 'hybrid/v1/files/local' )
        ->and( $url )->toContain( 'signature=' )
        ->and( $url )->toContain( 'expires=' );
} );

it( 'returns the file with its MIME type for a valid URL', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'report.txt', time() + 60 ) );

    expect( $response->get_status() )->toBe( 200 )
        ->and( $response->get_data() )->toBe( 'quarterly numbers' )
        ->and( $response->get_headers()['Content-Type'] )->toStartWith( 'text/plain' );
} );

it( 'sends a file as a download, so an uploaded page cannot run script on the site', function () {
    file_put_contents( $this->root . '/page.html', '<script>alert(1)</script>' );

    $response = qa_fs_get( SignedUrl::make( 'local', 'page.html', time() + 60 ) );

    expect( $response->get_status() )->toBe( 200 )
        ->and( $response->get_headers()['Content-Disposition'] ?? null )->toBe( 'attachment; filename="page.html"' );
} );

it( 'sends the raw file bytes, not JSON', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'report.txt', time() + 60 ) );

    ob_start();
    $served = apply_filters( 'rest_pre_serve_request', false, $response, new WP_REST_Request(), rest_get_server() );
    $output = ob_get_clean();

    expect( $served )->toBeTrue()
        ->and( $output )->toBe( 'quarterly numbers' );
} );

it( 'answers a HEAD request with the headers and no file bytes', function () {
    $url = SignedUrl::make( 'local', 'report.txt', time() + 60 );
    parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
    $route = $query['rest_route'] ?? substr( parse_url( $url, PHP_URL_PATH ), strlen( '/wp-json' ) );
    unset( $query['rest_route'] );

    $request = new WP_REST_Request( 'HEAD', $route );
    $request->set_query_params( $query );
    $response = rest_get_server()->dispatch( $request );

    ob_start();
    $served = apply_filters( 'rest_pre_serve_request', false, $response, $request, rest_get_server() );
    $output = ob_get_clean();

    expect( $response->get_status() )->toBe( 200 )
        ->and( $response->get_headers()['Content-Length'] )->toBe( (string) strlen( 'quarterly numbers' ) )
        ->and( $served )->toBeTrue()
        ->and( $output )->toBe( '' );
} );

it( 'refuses a link made by another copy of Hybrid with a disk of the same name', function () {
    // A second (scoped) copy on the same site: its own route, the same salt, a disk also named `local`.
    $other = new Hybrid\Filesystem\WordPress\FileRoute( $this->app->make( Hybrid\Filesystem\FilesystemManager::class ), 'other_vendor_hybrid/v1' );
    add_action( 'rest_api_init', [ $other, 'register' ] );

    $url = SignedUrl::make( 'local', 'report.txt', time() + 60 );
    parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
    unset( $query['rest_route'] );

    $request = new WP_REST_Request( 'GET', '/other_vendor_hybrid/v1/files/local' );
    $request->set_query_params( $query );

    expect( rest_get_server()->dispatch( $request )->get_status() )->toBe( 403 );
} );

it( 'refuses an expired URL', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'report.txt', time() - 10 ) );

    expect( $response->get_status() )->toBe( 403 );
} );

it( 'refuses a URL whose path was changed', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'report.txt', time() + 60 ), [ 'path' => 'other.txt' ] );

    expect( $response->get_status() )->toBe( 403 )
        ->and( $response->get_data() )->not->toBe( 'not yours' );
} );

it( 'refuses a URL whose signature was changed', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'report.txt', time() + 60 ), [ 'signature' => str_repeat( '0', 64 ) ] );

    expect( $response->get_status() )->toBe( 403 );
} );

it( 'refuses a URL whose expiry was pushed back', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'report.txt', time() - 10 ), [ 'expires' => time() + 3600 ] );

    expect( $response->get_status() )->toBe( 403 );
} );

it( 'returns 404 for a signed path that leaves the disk', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', '../wp-config.php', time() + 60 ) );

    expect( $response->get_status() )->toBe( 404 );
} );

it( 'returns 404 for a missing file', function () {
    $response = qa_fs_get( SignedUrl::make( 'local', 'missing.txt', time() + 60 ) );

    expect( $response->get_status() )->toBe( 404 );
} );

it( 'returns 404 for a disk that is not configured', function () {
    $response = qa_fs_get( SignedUrl::make( 'backups', 'report.txt', time() + 60 ) );

    expect( $response->get_status() )->toBe( 404 );
} );
