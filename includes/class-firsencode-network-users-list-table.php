<?php
/**
 * Table of site memberships across the network.
 *
 * @package Firsencode_Network_Users
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

/**
 * One row per user per site, with a "Remove from site" bulk action.
 */
class Firsencode_Network_Users_List_Table extends WP_List_Table {

	/**
	 * Holds the list of user objects.
	 *
	 * @var array
	 */
	private $users;

	/**
	 * Total number of rows (all pages).
	 *
	 * @var int
	 */
	private $total;

	/**
	 * Rows per page.
	 *
	 * @var int
	 */
	private $per_page;

	/**
	 * Constructor.
	 *
	 * @param array $users    Rows of the current page.
	 * @param int   $total    Total number of rows.
	 * @param int   $per_page Rows per page.
	 */
	public function __construct( $users, $total = 0, $per_page = 20 ) {
		parent::__construct(
			array(
				'singular' => 'user',
				'plural'   => 'users',
				'ajax'     => false,
			)
		);

		$this->users    = $users;
		$this->total    = (int) $total;
		$this->per_page = max( 1, (int) $per_page );
	}

	/**
	 * Get table columns.
	 *
	 * @return array
	 */
	public function get_columns(): array {
		return array(
			'cb'        => '<input type="checkbox" />',
			'name'      => __( 'Name', 'firsencode-network-users' ),
			'email'     => __( 'Email', 'firsencode-network-users' ),
			'role'      => __( 'Role', 'firsencode-network-users' ),
			'site_name' => __( 'Site', 'firsencode-network-users' ),
		);
	}

	/**
	 * Render checkbox column.
	 *
	 * @param object $item User item.
	 *
	 * @return string
	 */
	public function column_cb( $item ): string {
		return sprintf(
			'<label class="screen-reader-text" for="fnu-cb-%1$s-%2$s">%3$s</label>'
				. '<input type="checkbox" id="fnu-cb-%1$s-%2$s" name="user[]" value="%1$s,%2$s" />',
			esc_attr( (string) $item->ID ),
			esc_attr( (string) $item->blog_id ),
			esc_html(
				sprintf(
					/* translators: 1: user name, 2: site name. */
					__( 'Select %1$s on %2$s', 'firsencode-network-users' ),
					$item->display_name,
					$item->site_name
				)
			)
		);
	}

	/**
	 * Render name column.
	 *
	 * @param object $item User item.
	 *
	 * @return string
	 */
	public function column_name( $item ): string {
		return '<strong>' . esc_html( $item->display_name ) . '</strong><br />'
			. '<span class="description">' . esc_html( $item->user_login ) . '</span>';
	}

	/**
	 * Render email column.
	 *
	 * @param object $item User item.
	 *
	 * @return string
	 */
	public function column_email( $item ): string {
		return esc_html( $item->user_email );
	}

	/**
	 * Render role column.
	 *
	 * @param object $item User item.
	 *
	 * @return string
	 */
	public function column_role( $item ): string {
		return esc_html( $item->role );
	}

	/**
	 * Render site column.
	 *
	 * @param object $item User item.
	 *
	 * @return string
	 */
	public function column_site_name( $item ): string {
		return esc_html( $item->site_name );
	}

	/**
	 * Define available bulk actions.
	 *
	 * @return array
	 */
	public function get_bulk_actions(): array {
		return array(
			'remove' => __( 'Remove from site', 'firsencode-network-users' ),
		);
	}

	/**
	 * Prepare items for display.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->items           = $this->users;

		$this->set_pagination_args(
			array(
				'total_items' => $this->total,
				'per_page'    => $this->per_page,
			)
		);
	}

	/**
	 * Message when nothing matches.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No users found.', 'firsencode-network-users' );
	}
}
