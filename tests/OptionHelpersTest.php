<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Settings\OptionHelpers;
use WP_UnitTestCase;

class OptionHelpersTest extends WP_UnitTestCase {
	public function test_schema_default(): void {
		$result = OptionHelpers::schema_default( 'test' );

		$this->assertArrayHasKey( 'schema', $result );
		$this->assertArrayHasKey( 'default', $result );
		$this->assertEmpty( $result['schema'] );
		$this->assertEmpty( $result['default'] );
	}

	/** @return array<string, array<int, string|array{}|array<string, string>|object{default: string}>> */
	public static function for_schema_default_values(): array {
		return array(
			'empty'   => array( array(), '' ),
			'missing' => array( array( 'key' => 'value' ), '' ),
			'custom'  => array( array( 'default' => 'custom' ), 'custom' ),
			'invalid' => array( (object) array( 'default' => 'value' ), '' ),
		);
	}

	/**
	 * @param array{}|array<string, string>|object{default: string} $field
	 * @dataProvider for_schema_default_values
	 */
	public function test_schema_default_values( $field, string $expected ): void {
		add_filter(
			'themeplate_setting_test_schema',
			fn(): array => array( 'key' => $field )
		);

		$result = OptionHelpers::schema_default( 'test' );

		$this->assertSame( array( 'key' => $expected ), $result['default'] );
	}

	public function test_sanitize_option_value(): void {
		add_filter(
			'themeplate_setting_test_schema',
			fn(): array => array( 'key' => array( 'default' => 'value' ) )
		);

		$this->assertSame( array(), OptionHelpers::sanitize( null, 'test' ) );
		$this->assertSame( array(), OptionHelpers::sanitize( array(), 'test' ) );
		$this->assertSame( array( 'key' => 'value' ), OptionHelpers::sanitize( array( 'key' => '' ), 'test' ) );
		$this->assertSame( array( 'key' => 'custom' ), OptionHelpers::sanitize( array( 'key' => 'custom' ), 'test' ) );
	}

	/** @return array<string, array{string}> */
	public static function for_sanitize_without_schema_entry(): array {
		return array(
			'empty string' => array( '' ),
			'zero string'  => array( '0' ),
		);
	}

	/** @dataProvider for_sanitize_without_schema_entry */
	public function test_sanitize_keeps_empty_value_without_schema_entry( string $value ): void {
		add_filter(
			'themeplate_setting_test_schema',
			fn(): array => array( 'known' => array( 'default' => 'value' ) )
		);

		$this->assertSame(
			array(
				'known' => 'value',
				'extra' => $value,
			),
			OptionHelpers::sanitize(
				array(
					'known' => '',
					'extra' => $value,
				),
				'test'
			)
		);
	}
}
