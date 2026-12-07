<?php
/**
 * Which rows of which sites make up a page.
 *
 * @package Firsencode_Network_Users
 */

// phpcs:ignoreFile -- Tests.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QueryPlanTest extends TestCase {

	public static function pages(): array {
		$counts = array( 1 => 3, 2 => 0, 5 => 10, 7 => 2 );

		return array(
			'first page spans sites'  => array( $counts, 1, 5, array( 1 => array( 'offset' => 0, 'number' => 3 ), 5 => array( 'offset' => 0, 'number' => 2 ) ) ),
			'middle page inside site' => array( $counts, 2, 5, array( 5 => array( 'offset' => 2, 'number' => 5 ) ) ),
			'last page spans sites'   => array( $counts, 3, 5, array( 5 => array( 'offset' => 7, 'number' => 3 ), 7 => array( 'offset' => 0, 'number' => 2 ) ) ),
			'beyond the end'          => array( $counts, 4, 5, array() ),
			'everything on one page'  => array( $counts, 1, 100, array( 1 => array( 'offset' => 0, 'number' => 3 ), 5 => array( 'offset' => 0, 'number' => 10 ), 7 => array( 'offset' => 0, 'number' => 2 ) ) ),
			'no sites'                => array( array(), 1, 20, array() ),
			'invalid page and size'   => array( array( 3 => 4 ), 0, 0, array( 3 => array( 'offset' => 0, 'number' => 1 ) ) ),
		);
	}

	/**
	 * @dataProvider pages
	 */
	#[DataProvider( 'pages' )]
	public function test_plan_page( array $counts, int $page, int $per_page, array $expected ): void {
		$this->assertSame( $expected, Firsencode_Network_Users_Query::plan_page( $counts, $page, $per_page ) );
	}

	public function test_pages_cover_every_row_once(): void {
		$counts = array( 2 => 7, 3 => 1, 9 => 0, 4 => 13 );
		$seen   = 0;

		for ( $page = 1; $page <= 5; $page++ ) {
			foreach ( Firsencode_Network_Users_Query::plan_page( $counts, $page, 6 ) as $window ) {
				$seen += $window['number'];
			}
		}

		$this->assertSame( array_sum( $counts ), $seen );
	}
}
