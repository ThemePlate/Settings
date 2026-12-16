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

	/** @return array<string, array{mixed, mixed}> */
	public static function for_schema_default_values(): array {
		return array(
			'empty'         => array( array(), '' ),
			'missing'       => array( array( 'key' => 'value' ), '' ),
			'custom'        => array( array( 'default' => 'custom' ), 'custom' ),
			'invalid'       => array( (object) array( 'default' => 'value' ), '' ),
			'zero string'   => array( array( 'default' => '0' ), '0' ),
			'zero int'      => array( array( 'default' => 0 ), 0 ),
			'null default'  => array( array( 'default' => null ), '' ),
			'empty default' => array( array( 'default' => '' ), '' ),
			'empty list'    => array( array( 'default' => array() ), '' ),
		);
	}

	/**
	 * @param mixed $field
	 * @param mixed $expected
	 * @dataProvider for_schema_default_values
	 */
	public function test_schema_default_values( $field, $expected ): void {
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

	/** @return array<string, array{mixed}> */
	public static function for_sanitize_non_empty_values(): array {
		return array(
			'zero string' => array( '0' ),
			'zero int'    => array( 0 ),
			'zero float'  => array( 0.0 ),
			'false'       => array( false ),
		);
	}

	/**
	 * @param mixed $value
	 * @dataProvider for_sanitize_non_empty_values
	 */
	public function test_sanitize_keeps_non_empty_value_with_schema_entry( $value ): void {
		add_filter(
			'themeplate_setting_test_schema',
			fn(): array => array( 'key' => array( 'default' => 'value' ) )
		);

		$this->assertSame( array( 'key' => $value ), OptionHelpers::sanitize( array( 'key' => $value ), 'test' ) );
	}

	/** @return array<string, array{mixed}> */
	public static function for_sanitize_empty_values(): array {
		return array(
			'empty string' => array( '' ),
			'null'         => array( null ),
			'empty array'  => array( array() ),
		);
	}

	/**
	 * @param mixed $value
	 * @dataProvider for_sanitize_empty_values
	 */
	public function test_sanitize_replaces_empty_value_with_schema_default( $value ): void {
		add_filter(
			'themeplate_setting_test_schema',
			fn(): array => array( 'key' => array( 'default' => 'value' ) )
		);

		$this->assertSame( array( 'key' => 'value' ), OptionHelpers::sanitize( array( 'key' => $value ), 'test' ) );
	}

	public function test_sanitize_with_schema_entry_without_default(): void {
		add_filter(
			'themeplate_setting_test_schema',
			fn(): array => array(
				'zero'  => array( 'type' => 'string' ),
				'int'   => array( 'type' => 'string' ),
				'float' => array( 'type' => 'string' ),
				'false' => array( 'type' => 'string' ),
				'blank' => array( 'type' => 'string' ),
				'list'  => array( 'type' => 'string' ),
			)
		);

		$this->assertSame(
			array(
				'zero'  => '0',
				'int'   => 0,
				'float' => 0.0,
				'false' => false,
				'blank' => '',
				'list'  => '',
			),
			OptionHelpers::sanitize(
				array(
					'zero'  => '0',
					'int'   => 0,
					'float' => 0.0,
					'false' => false,
					'blank' => '',
					'list'  => array(),
				),
				'test'
			)
		);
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
