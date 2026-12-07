<?php
/**
 * Network Admin → Users → Network Users screen.
 *
 * @package Firsencode_Network_Users
 */

defined( 'ABSPATH' ) || exit;

/**
 * Menu, bulk action handler and screen.
 */
class Firsencode_Network_Users_Admin {

	const PAGE_SLUG        = 'firsencode-network-users';
	const CAPABILITY       = 'manage_network_users';
	const DEFAULT_PER_PAGE = 20;
	const MAX_PER_PAGE     = 100;

	/**
	 * User query.
	 *
	 * @var Firsencode_Network_Users_Query
	 */
	private $query;

	/**
	 * Bulk remover.
	 *
	 * @var Firsencode_Network_Users_Remover
	 */
	private $remover;

	/**
	 * Constructor.
	 *
	 * @param Firsencode_Network_Users_Query   $query   User query.
	 * @param Firsencode_Network_Users_Remover $remover Bulk remover.
	 */
	public function __construct( Firsencode_Network_Users_Query $query, Firsencode_Network_Users_Remover $remover ) {
		$this->query   = $query;
		$this->remover = $remover;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'network_admin_menu', array( $this, 'register_menu' ) );
		add_filter( 'removable_query_args', array( $this, 'removable_query_args' ) );
	}

	/**
	 * Drop the result counts from pagination links and the address bar.
	 *
	 * @param string[] $args Query arguments.
	 * @return string[]
	 */
	public function removable_query_args( $args ) {
		$args[] = 'removed';
		$args[] = 'skipped';

		return $args;
	}

	/**
	 * Add the screen under Network Admin → Users.
	 *
	 * @return void
	 */
	public function register_menu() {
		$hook = add_users_page(
			__( 'Firsencode Network Users', 'firsencode-network-users' ),
			__( 'Network Users', 'firsencode-network-users' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( $this, 'render' )
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( $this, 'handle_bulk_action' ) );
		}
	}

	/**
	 * Screen URL.
	 *
	 * @param array $args Query arguments.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( $args, network_admin_url( 'users.php?page=' . self::PAGE_SLUG ) );
	}

	/**
	 * Run the "Remove from site" bulk action, then redirect back (no resubmission on reload).
	 *
	 * @return void
	 */
	public function handle_bulk_action() {
		// Bulk action from the top (action) or bottom (action2) selector of the table.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked below once the action is known.
		$action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';

		if ( 'remove' !== $action && isset( $_POST['action2'] ) ) {
			$action = sanitize_key( wp_unslash( $_POST['action2'] ) );
		}
		// phpcs:enable

		if ( 'remove' !== $action ) {
			return;
		}

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'firsencode-network-users' ), 403 );
		}

		// WP_List_Table prints this nonce field (bulk-{plural}).
		check_admin_referer( 'bulk-users' );

		$items  = isset( $_POST['user'] ) && is_array( $_POST['user'] )
			? array_map( 'sanitize_text_field', wp_unslash( $_POST['user'] ) )
			: array();
		$result = $this->remover->remove( $items );
		$args   = $this->filters();

		wp_safe_redirect(
			self::url(
				array_filter(
					array(
						'role'     => $args['role'],
						's'        => $args['search'],
						'paged'    => $args['paged'] > 1 ? $args['paged'] : null,
						'per_page' => self::DEFAULT_PER_PAGE !== $args['per_page'] ? $args['per_page'] : null,
						'removed'  => $result['removed'],
						'skipped'  => $result['skipped'],
					),
					static function ( $value ) {
						return null !== $value && '' !== $value;
					}
				)
			)
		);
		exit;
	}

	/**
	 * Current filters from the URL.
	 *
	 * @return array{role: string, search: string, paged: int, per_page: int}
	 */
	private function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$role     = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		$paged    = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
		$per_page = isset( $_GET['per_page'] ) ? absint( $_GET['per_page'] ) : self::DEFAULT_PER_PAGE;
		// phpcs:enable

		$roles = wp_roles()->get_names();

		return array(
			'role'     => isset( $roles[ $role ] ) ? $role : '',
			'search'   => $search,
			'paged'    => max( 1, $paged ),
			'per_page' => min( self::MAX_PER_PAGE, max( 1, $per_page ) ),
		);
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'firsencode-network-users' ) );
		}

		require_once FIRSENCODE_NETWORK_USERS_PATH . 'includes/class-firsencode-network-users-list-table.php';

		$filters = $this->filters();
		$page    = $this->query->get_page(
			$filters['role'],
			$filters['search'],
			$filters['paged'],
			$filters['per_page']
		);
		$roles   = wp_roles()->get_names();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Result counts of the redirect after the bulk action.
		$notice = isset( $_GET['removed'], $_GET['skipped'] )
			? array(
				'removed' => absint( $_GET['removed'] ),
				'skipped' => absint( $_GET['skipped'] ),
			)
			: null;
		// phpcs:enable

		$list_table = new Firsencode_Network_Users_List_Table( $page['rows'], $page['total'], $filters['per_page'] );
		$list_table->prepare_items();

		require FIRSENCODE_NETWORK_USERS_PATH . 'includes/views/admin-page.php';
	}
}
