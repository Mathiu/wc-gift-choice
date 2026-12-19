<?php
/**
 * Builds a WordPress.org-ready ZIP archive of the plugin.
 *
 * Usage: composer zip
 *
 * @package WC_Gift_Choice
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

/**
 * Stop the build with an error message.
 */
function wcgc_build_zip_fail( string $message ): void {
    fwrite( STDERR, 'Error: ' . $message . PHP_EOL );
    exit( 1 );
}

/**
 * Determine whether a file or directory should be excluded from the archive.
 */
function wcgc_build_zip_should_skip( string $name ): bool {
    return str_starts_with( $name, '.' )
        || in_array( $name, [ 'Thumbs.db', 'node_modules', 'vendor' ], true )
        || str_ends_with( $name, '.log' )
        || str_ends_with( $name, '~' )
        || str_ends_with( $name, '.swp' );
}

/**
 * Get the path of a file relative to the plugin root, using forward slashes.
 */
function wcgc_build_zip_relative_path( string $full_path, string $plugin_root ): string {
    $root_prefix_length = strlen( rtrim( $plugin_root, '/\\' ) ) + 1;
    return str_replace( '\\', '/', substr( $full_path, $root_prefix_length ) );
}

/**
 * Recursively collect files from a directory keyed by plugin-relative path.
 */
function wcgc_build_zip_collect_directory( string $directory, string $plugin_root ): array {
    if ( ! is_dir( $directory ) ) {
        wcgc_build_zip_fail( sprintf( 'Required directory not found: %s', $directory ) );
    }

    $files    = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator( $directory, FilesystemIterator::SKIP_DOTS ),
            static function ( SplFileInfo $file ): bool {
                return ! wcgc_build_zip_should_skip( $file->getFilename() );
            }
        ),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ( $iterator as $file ) {
        if ( ! $file->isFile() ) {
            continue;
        }

        $full_path                         = $file->getPathname();
        $files[ wcgc_build_zip_relative_path( $full_path, $plugin_root ) ] = $full_path;
    }

    return $files;
}

$plugin_root = dirname( __DIR__ );
$plugin_slug = 'wc-gift-choice';

if ( ! class_exists( 'ZipArchive' ) ) {
    wcgc_build_zip_fail( 'The PHP zip extension is required. Enable ext-zip and try again.' );
}

$main_file = $plugin_root . '/' . $plugin_slug . '.php';
if ( ! is_file( $main_file ) ) {
    wcgc_build_zip_fail( sprintf( 'Plugin main file not found: %s', $main_file ) );
}

$main_contents = file_get_contents( $main_file );
if ( false === $main_contents || ! preg_match( "/define\(\s*'WCGC_VERSION',\s*'([^']+)'\s*\)/", $main_contents, $matches ) ) {
    wcgc_build_zip_fail( sprintf( 'Unable to determine plugin version from %s.', $plugin_slug . '.php' ) );
}

$version = preg_replace( '/[^A-Za-z0-9._-]/', '', $matches[1] );
if ( '' === $version ) {
    wcgc_build_zip_fail( 'Plugin version is empty.' );
}

$files           = [];
$required_files  = [
    $main_file,
    $plugin_root . '/uninstall.php',
    $plugin_root . '/readme.txt',
    $plugin_root . '/LICENSE',
];
$included_directories = [
    'includes',
    'templates',
    'assets',
    'languages',
];

foreach ( $required_files as $full_path ) {
    if ( ! is_file( $full_path ) ) {
        wcgc_build_zip_fail( sprintf( 'Required file not found: %s', $full_path ) );
    }
    $files[ wcgc_build_zip_relative_path( $full_path, $plugin_root ) ] = $full_path;
}

foreach ( $included_directories as $directory ) {
    $files += wcgc_build_zip_collect_directory( $plugin_root . '/' . $directory, $plugin_root );
}

ksort( $files );

$dist_directory = $plugin_root . '/dist';
if ( ! is_dir( $dist_directory ) && ! mkdir( $dist_directory, 0755, true ) && ! is_dir( $dist_directory ) ) {
    wcgc_build_zip_fail( sprintf( 'Unable to create output directory: %s', $dist_directory ) );
}

$zip_path    = $dist_directory . '/' . $plugin_slug . '-' . $version . '.zip';
$zip         = new ZipArchive();
$open_result = $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
if ( true !== $open_result ) {
    wcgc_build_zip_fail( sprintf( 'Unable to create ZIP archive "%s" (ZipArchive error %s).', $zip_path, (string) $open_result ) );
}

foreach ( $files as $relative_path => $full_path ) {
    $archive_path = $plugin_slug . '/' . $relative_path;
    if ( ! $zip->addFile( $full_path, $archive_path ) ) {
        $zip->close();
        if ( is_file( $zip_path ) ) {
            unlink( $zip_path );
        }
        wcgc_build_zip_fail( sprintf( 'Unable to add "%s" to the ZIP archive.', $relative_path ) );
    }
}

if ( ! $zip->close() ) {
    if ( is_file( $zip_path ) ) {
        unlink( $zip_path );
    }
    wcgc_build_zip_fail( 'Unable to finalize the ZIP archive.' );
}

$file_size = filesize( $zip_path );
$size_kb   = false === $file_size ? '0.0' : number_format( $file_size / 1024, 1 );
printf(
    'Created %s (%d files, %s KB)' . PHP_EOL,
    'dist/' . basename( $zip_path ),
    count( $files ),
    $size_kb
);
