<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Core\Field\InputField;
use ThemePlate\Settings\OptionHandler;
use WP_UnitTestCase;

class OptionHandlerTest extends WP_UnitTestCase {
	private OptionHandler $handler;
	private InputField $field;

	private string $data_key = 'test';
	private string $default  = 'important!';

	public function setUp(): void {
		parent::setUp();

		$config = array( 'default' => $this->default );

		if ( 'test_handling_repeatable' === $this->getName() ) {
			$config['repeatable'] = true;
		}

		$this->handler = new OptionHandler();
		$this->field   = new InputField( $this->data_key, $config );
	}

	public function test_handling_defaults(): void {
		$option_name = 'default_tester';

		$this->assertSame( $this->default, $this->handler->get_value( $this->field, '', $option_name ) );
	}

	public function test_handling_values(): void {
		$option_name = 'default_tester';

		add_option( $option_name, array( $this->data_key => 'wanted' ) );
		$this->assertSame( 'wanted', $this->handler->get_value( $this->field, '', $option_name ) );
	}

	public function test_handling_with_data_prefix(): void {
		$option_name = 'tester';
		$data_prefix = 'my_data_';

		add_option( $option_name, array( $data_prefix . $this->data_key => 'prefixed-value' ) );
		$this->assertSame( 'prefixed-value', $this->handler->get_value( $this->field, $data_prefix, $option_name ) );
	}

	/** @return array<string, array{mixed}> */
	public static function for_handling_non_empty_values(): array {
		return array(
			'zero string' => array( '0' ),
			'zero int'    => array( 0 ),
			'zero float'  => array( 0.0 ),
			'false'       => array( false ),
		);
	}

	/**
	 * @param mixed $value
	 * @dataProvider for_handling_non_empty_values
	 */
	public function test_handling_non_empty_values( $value ): void {
		$option_name = 'zero_tester';
		$field       = new InputField( 'count', array( 'default' => '5' ) );

		add_option( $option_name, array( 'count' => $value ) );
		$this->assertSame( $value, $this->handler->get_value( $field, '', $option_name ) );
	}

	/** @return array<string, array{array<string, mixed>}> */
	public static function for_handling_empty_values(): array {
		return array(
			'empty string' => array( array( 'count' => '' ) ),
			'null'         => array( array( 'count' => null ) ),
			'empty array'  => array( array( 'count' => array() ) ),
			'missing key'  => array( array( 'other' => 'value' ) ),
		);
	}

	/**
	 * @param array<string, mixed> $stored
	 * @dataProvider for_handling_empty_values
	 */
	public function test_handling_empty_values( array $stored ): void {
		$option_name = 'empty_tester';
		$field       = new InputField( 'count', array( 'default' => '5' ) );

		add_option( $option_name, $stored );
		$this->assertSame( '5', $this->handler->get_value( $field, '', $option_name ) );
	}

	public function test_handling_several_options_through_one_handler(): void {
		add_option( 'first_tester', array( $this->data_key => 'first' ) );
		add_option( 'second_tester', array( $this->data_key => 'second' ) );

		$this->assertSame( 'first', $this->handler->get_value( $this->field, '', 'first_tester' ) );
		$this->assertSame( 'second', $this->handler->get_value( $this->field, '', 'second_tester' ) );
		$this->assertSame( $this->default, $this->handler->get_value( $this->field, '', 'missing_tester' ) );
	}

	public function test_handling_a_read_after_an_update(): void {
		$option_name = 'updated_tester';

		add_option( $option_name, array( $this->data_key => 'before' ) );
		$this->assertSame( 'before', $this->handler->get_value( $this->field, '', $option_name ) );

		update_option( $option_name, array( $this->data_key => 'after' ) );
		$this->assertSame( 'after', $this->handler->get_value( $this->field, '', $option_name ) );

		delete_option( $option_name );
		$this->assertSame( $this->default, $this->handler->get_value( $this->field, '', $option_name ) );
	}

	public function test_handling_repeatable(): void {
		$option_name  = 'another_tester';
		$data_prefix  = 'another_data_';
		$option_value = 'another-value';

		add_option( $option_name, array( $data_prefix . $this->data_key => $option_value ) );
		$this->assertSame( array( $option_value ), $this->handler->get_value( $this->field, $data_prefix, $option_name ) );
		$this->assertSame( array( $this->default ), $this->handler->get_value( $this->field, '', $option_name ) );
	}
}
