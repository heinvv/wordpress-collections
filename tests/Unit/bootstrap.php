<?php
/**
 * Unit tests load the plugin's classes through Composer, with no WordPress around them.
 * WordPress functions a test needs are mocked with Brain Monkey (see TestCase).
 */

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

defined( 'ABSPATH' ) || define( 'ABSPATH', '/tmp/wordpress/' );
