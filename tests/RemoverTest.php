<?php
/**
 * Bulk action values.
 *
 * @package Firsencode_Network_Users
 */

// phpcs:ignoreFile -- Tests.

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RemoverTest extends TestCase {

	public static function items(): array {
		return array(
			'valid'          => array( '12,3', array( 12, 3 ) ),
			'spaces'         => array( ' 12 , 3 ', array( 12, 3 ) ),
			'zero user'      => array( '0,3', null ),
			'zero site'      => array( '12,0', null ),
			'negative'       => array( '-1,3', null ),
			'missing site'   => array( '12', null ),
			'extra value'    => array( '12,3,4', null ),
			'not a number'   => array( 'admin,3', null ),
			'empty'          => array( '', null ),
		);
	}

	/**
	 * @dataProvider items
	 */
	#[DataProvider( 'items' )]
	public function test_parse_item( string $item, ?array $expected ): void {
		$this->assertSame( $expected, Firsencode_Network_Users_Remover::parse_item( $item ) );
	}
}
