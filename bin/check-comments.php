<?php

$repository_root = dirname( __DIR__ );

$folders_to_scan = array( 'includes', 'templates', 'tests', 'examples', 'bin', 'docker' );
$files_to_scan   = array( 'collections-dashboard.php', 'uninstall.php' );
$skipped_folders = array( 'vendor', 'node_modules', 'build', 'dist' );

$comments_a_tool_needs = array(
	'/^(\/\/|#|\/\*+)\s*translators:/i',
	'/^(\/\/|#|\/\*+)\s*phpcs:/',
	'/^\/\*\*?\s*\n?\s*\*?\s*Plugin Name:/',
);

function php_files_in( string $folder, array $skipped_folders ): array {
	$found = array();
	if ( ! is_dir( $folder ) ) {
		return $found;
	}
	$directory = new RecursiveDirectoryIterator( $folder, FilesystemIterator::SKIP_DOTS );
	$filtered  = new RecursiveCallbackFilterIterator(
		$directory,
		static fn( SplFileInfo $file ) => ! ( $file->isDir() && in_array( $file->getFilename(), $skipped_folders, true ) )
	);
	foreach ( new RecursiveIteratorIterator( $filtered ) as $file ) {
		if ( 'php' === $file->getExtension() ) {
			$found[] = $file->getPathname();
		}
	}
	return $found;
}

$command_line_files = array_slice( $argv, 1 );
if ( $command_line_files ) {
	$php_files = array_filter( $command_line_files, static fn( string $file ) => str_ends_with( $file, '.php' ) && is_file( $file ) );
} else {
	$php_files = array_map( static fn( string $file ) => $repository_root . '/' . $file, $files_to_scan );
	foreach ( $folders_to_scan as $folder ) {
		$php_files = array_merge( $php_files, php_files_in( $repository_root . '/' . $folder, $skipped_folders ) );
	}
}

$comments_found = array();
foreach ( $php_files as $php_file ) {
	foreach ( token_get_all( (string) file_get_contents( $php_file ) ) as $token ) {
		if ( ! is_array( $token ) || ! in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
			continue;
		}
		$comment_text = trim( $token[1] );
		foreach ( $comments_a_tool_needs as $allowed_comment_pattern ) {
			if ( preg_match( $allowed_comment_pattern, $comment_text ) ) {
				continue 2;
			}
		}
		$first_line       = strtok( $comment_text, "\n" );
		$comments_found[] = sprintf( '%s:%d  %s', str_replace( $repository_root . '/', '', $php_file ), $token[2], mb_strimwidth( $first_line, 0, 100, '…' ) );
	}
}

if ( $comments_found ) {
	fwrite( STDERR, implode( "\n", $comments_found ) . "\n\n" );
	fwrite( STDERR, count( $comments_found ) . " comments found. Say it in the code instead: a longer name for the variable, function or class. See CLAUDE.md.\n" );
	exit( 1 );
}
echo 'No comments in ' . count( $php_files ) . " PHP files.\n";
