<?php
/**
 * Plugin Name: Firsencode Network Users
 * Description: See every user of a multisite network in one table, filter by role, search, and remove users from sites in bulk.
 * Version: 1.2.0
 * Author: Firsencode
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: firsencode-network-users
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Network: true
 *
 * @package Firsencode_Network_Users
 */

defined( 'ABSPATH' ) || exit;

define( 'FIRSENCODE_NETWORK_USERS_VERSION', '1.2.0' );
define( 'FIRSENCODE_NETWORK_USERS_PATH', plugin_dir_path( __FILE__ ) );

require_once FIRSENCODE_NETWORK_USERS_PATH . 'includes/class-firsencode-network-users-query.php';
require_once FIRSENCODE_NETWORK_USERS_PATH . 'includes/class-firsencode-network-users-remover.php';
require_once FIRSENCODE_NETWORK_USERS_PATH . 'includes/class-firsencode-network-users-admin.php';

if ( is_multisite() ) {
	$firsencode_network_users_admin = new Firsencode_Network_Users_Admin(
		new Firsencode_Network_Users_Query(),
		new Firsencode_Network_Users_Remover()
	);
	$firsencode_network_users_admin->register();
	unset( $firsencode_network_users_admin );
}
