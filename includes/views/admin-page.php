<?php
/**
 * Network Users screen template. Rendered by Firsencode_Network_Users_Admin::render().
 *
 * @package Firsencode_Network_Users
 *
 * @var array                               $filters    Current filters: role, search, paged, per_page.
 * @var array<string, string>               $roles      Role slug => name.
 * @var array{removed: int, skipped: int}|null $notice  Result of the last bulk action.
 * @var Firsencode_Network_Users_List_Table $list_table Table.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable Generic.Files.LineLength -- Template markup.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included inside a method, not in the global scope.

$base_url = Firsencode_Network_Users_Admin::url();
?>
<div class="wrap">
	<h1>
		<?php
		esc_html_e( 'Firsencode Network Users', 'firsencode-network-users' );

		if ( '' !== $filters['role'] ) {
			echo ': ' . esc_html( Firsencode_Network_Users_Query::role_name( $filters['role'] ) );
		}
		?>
	</h1>

	<?php if ( is_array( $notice ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of removed memberships, 2: number of skipped ones. */
					__( 'Removed from sites: %1$d. Skipped (super admins, yourself or not a member): %2$d.', 'firsencode-network-users' ),
					$notice['removed'],
					$notice['skipped']
				)
			);
			?>
		</p></div>
	<?php endif; ?>

	<ul class="subsubsub">
		<li class="all">
			<a href="<?php echo esc_url( $base_url ); ?>"<?php echo '' === $filters['role'] ? ' class="current" aria-current="page"' : ''; ?>>
				<?php esc_html_e( 'All', 'firsencode-network-users' ); ?>
			</a>
		</li>
		<?php foreach ( $roles as $slug => $name ) : ?>
			<li>
				|
				<a href="<?php echo esc_url( add_query_arg( 'role', $slug, $base_url ) ); ?>"<?php echo $slug === $filters['role'] ? ' class="current" aria-current="page"' : ''; ?>>
					<?php echo esc_html( translate_user_role( $name ) ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>

	<form method="get" action="<?php echo esc_url( network_admin_url( 'users.php' ) ); ?>">
		<input type="hidden" name="page" value="<?php echo esc_attr( Firsencode_Network_Users_Admin::PAGE_SLUG ); ?>" />
		<input type="hidden" name="role" value="<?php echo esc_attr( $filters['role'] ); ?>" />
		<p class="search-box">
			<label class="screen-reader-text" for="fnu-search-input"><?php esc_html_e( 'Search users', 'firsencode-network-users' ); ?></label>
			<input type="search" id="fnu-search-input" name="s" placeholder="<?php esc_attr_e( 'Email, username or name', 'firsencode-network-users' ); ?>" value="<?php echo esc_attr( $filters['search'] ); ?>" />
			<input type="submit" class="button" value="<?php esc_attr_e( 'Search users', 'firsencode-network-users' ); ?>" />
		</p>
	</form>

	<form method="post" onsubmit="return confirm( '<?php echo esc_js( __( 'Remove the selected users from these sites? Their accounts are not deleted.', 'firsencode-network-users' ) ); ?>' );">
		<?php $list_table->display(); ?>
	</form>
</div>
