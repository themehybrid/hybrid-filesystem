<?php

use Hybrid\Core\Application;
use Hybrid\Core\Facades\Facade;
use Hybrid\Filesystem\FilesystemManager;
use Hybrid\Filesystem\FilesystemServiceProvider;
use Hybrid\Filesystem\WordPress\FileRoute;
use Hybrid\Tools\Config\Repository;

/**
 * A folder under the system temp folder, unique to the caller.
 */
function qa_fs_temp_dir( string $name ): string {
    $dir = sys_get_temp_dir() . '/hybrid-filesystem-qa/' . $name . '-' . bin2hex( random_bytes( 4 ) );

    mkdir( $dir, 0777, true );

    return $dir;
}

/**
 * A Hybrid app with a `local` disk rooted at $root, and the signed file route registered.
 */
function qa_fs_app( string $root ): Application {
    $app = new Application( qa_fs_temp_dir( 'base' ) );
    $app->instance( 'config', new Repository( [
        'filesystems' => [
            'default' => 'local',
            'disks'   => [
                'local' => [
                    'driver' => 'local',
                    'root'   => $root,
                ],
            ],
        ],
    ] ) );

    Facade::clearResolvedInstances();
    Facade::setFacadeApplication( $app );

    $app->register( new FilesystemServiceProvider( $app ) );
    $app->bootstrapWith( [] );
    $app->boot();

    remove_all_actions( 'rest_api_init' );
    remove_all_filters( 'rest_pre_serve_request' );
    $GLOBALS['wp_rest_server'] = null;

    $route = new FileRoute( $app->make( FilesystemManager::class ) );
    add_action( 'rest_api_init', [ $route, 'register' ] );

    return $app;
}

/**
 * GET the file route with the query arguments of the given signed URL.
 */
function qa_fs_get( string $url, array $override = [] ): WP_REST_Response {
    parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );

    $route = $query['rest_route'] ?? substr( parse_url( $url, PHP_URL_PATH ), strlen( '/wp-json' ) );
    unset( $query['rest_route'] );

    $request = new WP_REST_Request( 'GET', $route );
    $request->set_query_params( array_merge( $query, $override ) );

    return rest_get_server()->dispatch( $request );
}
