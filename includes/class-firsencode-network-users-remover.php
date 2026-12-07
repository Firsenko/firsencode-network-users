<?php
/**
 * Removes users from sites (the bulk action).
 *
 * @package Firsencode_Network_Users
 */

defined( 'ABSPATH' ) || exit;

/**
 * Removes site memberships. Accounts are never deleted.
 */
class Firsencode_Network_Users_Remover {

	/**
	 * Parse a "user_id,blog_id" checkbox value.
	 *
	 * @param string $item Value.
	 * @return array{0: int, 1: int}|null User ID and site ID, or null when invalid.
	 */
	public static function parse_item( $item ) {
		if ( ! preg_match( '/^\s*(\d+)\s*,\s*(\d+)\s*$/', (string) $item, $m ) ) {
			return null;
		}

		$user_id = (int) $m[1];
		$blog_id = (int) $m[2];

		return $user_id > 0 && $blog_id > 0 ? array( $user_id, $blog_id ) : null;
	}

	/**
	 * Remove users from sites. Super admins and the current user are skipped.
	 *
	 * @param string[] $items "user_id,blog_id" values.
	 * @return array{removed: int, skipped: int}
	 */
	public function remove( array $items ) {
		$result = array(
			'removed' => 0,
			'skipped' => 0,
		);

		foreach ( $items as $item ) {
			$parsed = self::parse_item( $item );

			if ( null === $parsed ) {
				continue;
			}

			list( $user_id, $blog_id ) = $parsed;

			$member = get_site( $blog_id ) && is_user_member_of_blog( $user_id, $blog_id );

			if ( ! $member || $this->is_protected( $user_id ) ) {
				++$result['skipped'];
				continue;
			}

			if ( true === remove_user_from_blog( $user_id, $blog_id ) ) {
				++$result['removed'];
			} else {
				++$result['skipped'];
			}
		}

		return $result;
	}

	/**
	 * Super admins and the current user are never removed.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	private function is_protected( $user_id ) {
		return get_current_user_id() === $user_id || is_super_admin( $user_id );
	}
}
