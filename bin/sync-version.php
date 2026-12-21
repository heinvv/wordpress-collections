<?php
/**
 * Keeps the plugin's version the same everywhere. The `Version:` line in the plugin
 * header is the one to edit; this copies it to the version constant, readme.txt's
 * `Stable tag` and package.json's `version`.
 *
 *   php bin/sync-version.php           rewrite the copies
 *   php bin/sync-version.php --check   only report; exit 1 when a copy differs
 */

$root  = dirname( __DIR__ );
$check = in_array( '--check', $argv, true );

$main = file_get_contents( "$root/wordpress-collections.php" );
if ( ! preg_match( '/^ \* Version:\s*(\S+)/m', $main, $match ) ) {
	fwrite( STDERR, "No \"Version:\" line in wordpress-collections.php.\n" );
	exit( 1 );
}
$version = $match[1];

$copies = array(
	'wordpress-collections.php' => array( "/(define\\( 'WORDPRESS_COLLECTIONS_VERSION', ')[^']*(' \\);)/", '${1}' . $version . '${2}' ),
	'readme.txt'                => array( '/^(Stable tag:\s*)\S+/m', '${1}' . $version ),
	'package.json'              => array( '/^(  "version": ")[^"]*(")/m', '${1}' . $version . '${2}' ),
);

$drift = array();
foreach ( $copies as $file => list( $pattern, $replacement ) ) {
	$before = file_get_contents( "$root/$file" );
	if ( ! preg_match( $pattern, $before ) ) {
		fwrite( STDERR, "Can't find the version in $file.\n" );
		exit( 1 );
	}
	$after = preg_replace( $pattern, $replacement, $before, 1 );
	if ( $after === $before ) {
		continue;
	}
	$drift[] = $file;
	if ( ! $check ) {
		file_put_contents( "$root/$file", $after );
	}
}

if ( ! $drift ) {
	echo "Version $version everywhere.\n";
	exit( 0 );
}
if ( $check ) {
	fwrite( STDERR, 'Not at version ' . $version . ': ' . implode( ', ', $drift ) . ". Run composer sync-version.\n" );
	exit( 1 );
}
echo 'Set version ' . $version . ' in ' . implode( ', ', $drift ) . ".\n";
