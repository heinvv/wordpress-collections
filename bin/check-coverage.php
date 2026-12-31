<?php

[ , $minimum_line_coverage_percentage ] = $argv + array( 1 => '0' );
$clover_reports                         = array_slice( $argv, 2 );

$times_each_statement_ran = array();
foreach ( $clover_reports as $clover_report ) {
	$report = simplexml_load_file( $clover_report );
	if ( false === $report ) {
		fwrite( STDERR, "Cannot read the coverage report $clover_report.\n" );
		exit( 1 );
	}
	foreach ( $report->xpath( '//file' ) as $covered_file ) {
		$path_inside_includes = preg_replace( '#^.*/includes/#', 'includes/', (string) $covered_file['name'] );
		foreach ( $covered_file->line as $line ) {
			if ( 'stmt' !== (string) $line['type'] ) {
				continue;
			}
			$line_number = (int) $line['num'];
			$times_each_statement_ran[ $path_inside_includes ][ $line_number ] = max( $times_each_statement_ran[ $path_inside_includes ][ $line_number ] ?? 0, (int) $line['count'] );
		}
	}
}

$statements_in_total   = 0;
$statements_that_ran   = 0;
$coverage_of_each_file = array();
foreach ( $times_each_statement_ran as $file => $times_each_line_ran ) {
	$statements_in_file      = count( $times_each_line_ran );
	$statements_that_ran_now = count( array_filter( $times_each_line_ran ) );
	$statements_in_total    += $statements_in_file;
	$statements_that_ran    += $statements_that_ran_now;
	if ( $statements_in_file > 0 ) {
		$coverage_of_each_file[ $file ] = array( 100 * $statements_that_ran_now / $statements_in_file, $statements_that_ran_now, $statements_in_file );
	}
}
uasort( $coverage_of_each_file, static fn( array $one, array $other ) => $one[0] <=> $other[0] ?: $other[2] <=> $one[2] );

$line_coverage_percentage = $statements_in_total ? 100 * $statements_that_ran / $statements_in_total : 0;

echo "Least covered files:\n";
foreach ( array_slice( $coverage_of_each_file, 0, 15, true ) as $file => [ $percentage, $ran, $total ] ) {
	printf( "  %5.1f%%  %4d of %-4d  %s\n", $percentage, $ran, $total, $file );
}
printf( "\nPHP line coverage, unit and integration tests together: %.1f%% (%d of %d statements). Minimum: %s%%.\n", $line_coverage_percentage, $statements_that_ran, $statements_in_total, $minimum_line_coverage_percentage );

if ( $line_coverage_percentage < (float) $minimum_line_coverage_percentage ) {
	fwrite( STDERR, "The coverage is below the minimum. Add tests for the code you changed.\n" );
	exit( 1 );
}
