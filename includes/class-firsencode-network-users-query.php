<?php
/**
 * Reads users of every site in the network, one page at a time.
 *
 * @package Firsencode_Network_Users
 */

defined( 'ABSPATH' ) || exit;

/**
 * Network-wide user query.
 *
 * Each row is a site membership: a user on a site, with the role there. The
 * query counts the matching users of every site first and then loads only the
 * rows of the requested page, so large sites do not load all their users.
 */
class Firsencode_Network_Users_Query {

	/**
	 * IDs of the active sites of the network (not deleted, archived or spam).
	 *
	 * @return int[]
	 */
	public function site_ids() {
		return array_map(
			'intval',
			get_sites(
				array(
					'fields'   => 'ids',
					'number'   => 0, // All sites; the default would stop at 100.
					'deleted'  => 0,
					'archived' => 0,
					'spam'     => 0,
				)
			)
		);
	}

	/**
	 * One page of site memberships.
	 *
	 * @param string $role     Role slug ('' = all roles).
	 * @param string $search   Search text (email, login or display name).
	 * @param int    $page     Page number, from 1.
	 * @param int    $per_page Rows per page.
	 * @return array{total: int, rows: array<int, object>}
	 */
	public function get_page( $role, $search, $page, $per_page ) {
		$counts = array();

		foreach ( $this->site_ids() as $site_id ) {
			switch_to_blog( $site_id );
			$counts[ $site_id ] = $this->count_users( $role, $search );
			restore_current_blog();
		}

		$rows = array();

		foreach ( self::plan_page( $counts, $page, $per_page ) as $site_id => $window ) {
			switch_to_blog( $site_id );
			$rows = array_merge(
				$rows,
				$this->load_rows( $site_id, $role, $search, $window['offset'], $window['number'] )
			);
			restore_current_blog();
		}

		return array(
			'total' => array_sum( $counts ),
			'rows'  => $rows,
		);
	}

	/**
	 * Which rows of which sites make up a page.
	 *
	 * @param array<int, int> $counts   Matching users per site ID, in display order.
	 * @param int             $page     Page number, from 1.
	 * @param int             $per_page Rows per page.
	 * @return array<int, array{offset: int, number: int}> Site ID => window of that site's users.
	 */
	public static function plan_page( array $counts, $page, $per_page ) {
		$per_page = max( 1, (int) $per_page );
		$start    = ( max( 1, (int) $page ) - 1 ) * $per_page;
		$end      = $start + $per_page;
		$position = 0;
		$plan     = array();

		foreach ( $counts as $site_id => $count ) {
			$count = (int) $count;
			$from  = max( $start, $position );
			$to    = min( $end, $position + $count );

			if ( $to > $from ) {
				$plan[ $site_id ] = array(
					'offset' => $from - $position,
					'number' => $to - $from,
				);
			}

			$position += $count;

			if ( $position >= $end ) {
				break;
			}
		}

		return $plan;
	}

	/**
	 * Query arguments for the users of the current site.
	 *
	 * @param string $role   Role slug.
	 * @param string $search Search text.
	 * @return array
	 */
	private function query_args( $role, $search ) {
		$args = array(
			'orderby' => 'login',
			'order'   => 'ASC',
		);

		if ( '' !== $role ) {
			$args['role'] = $role;
		}

		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_email', 'user_login', 'display_name' );
		}

		return $args;
	}

	/**
	 * Number of matching users on the current site.
	 *
	 * @param string $role   Role slug.
	 * @param string $search Search text.
	 * @return int
	 */
	private function count_users( $role, $search ) {
		$query = new WP_User_Query(
			array_merge(
				$this->query_args( $role, $search ),
				array(
					'fields'      => 'ID',
					'number'      => 1,
					'count_total' => true,
				)
			)
		);

		return (int) $query->get_total();
	}

	/**
	 * Rows of the current site.
	 *
	 * @param int    $site_id Site ID.
	 * @param string $role    Role slug.
	 * @param string $search  Search text.
	 * @param int    $offset  First user.
	 * @param int    $number  Number of users.
	 * @return array<int, object>
	 */
	private function load_rows( $site_id, $role, $search, $offset, $number ) {
		$users = get_users(
			array_merge(
				$this->query_args( $role, $search ),
				array(
					'offset' => $offset,
					'number' => $number,
				)
			)
		);

		$site_name = get_bloginfo( 'name' );
		$rows      = array();

		foreach ( $users as $user ) {
			$rows[] = (object) array(
				'ID'           => (int) $user->ID,
				'display_name' => $user->display_name,
				'user_login'   => $user->user_login,
				'user_email'   => $user->user_email,
				'role'         => implode( ', ', array_map( array( __CLASS__, 'role_name' ), (array) $user->roles ) ),
				'site_name'    => $site_name,
				'blog_id'      => (int) $site_id,
			);
		}

		return $rows;
	}

	/**
	 * Translated role name for a role slug.
	 *
	 * @param string $role Role slug.
	 * @return string
	 */
	public static function role_name( $role ) {
		$names = wp_roles()->get_names();

		return isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : (string) $role;
	}
}
