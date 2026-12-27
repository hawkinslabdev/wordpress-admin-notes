<?php

$tests_dir = getenv( 'WP_TESTS_DIR' );
require_once $tests_dir . '/includes/functions.php';

tests_add_filter( 'muplugins_loaded', function () {
    require_once dirname( __DIR__ ) . '/admin-team-notes.php';
} );

require $tests_dir . '/includes/bootstrap.php';
