<?php
/**
 * PHPUnit bootstrap without WordPress.
 *
 * @package Firsencode_Network_Users
 */

// phpcs:ignoreFile -- Test bootstrap.

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/class-firsencode-network-users-query.php';
require_once dirname( __DIR__ ) . '/includes/class-firsencode-network-users-remover.php';
