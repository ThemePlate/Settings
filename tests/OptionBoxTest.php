<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Core\Field\ColorField;
use ThemePlate\Core\Field\EditorField;
use ThemePlate\Core\Field\LinkField;
use ThemePlate\Core\Field\SelectField;
use ThemePlate\Core\Helper\FormHelper;
use ThemePlate\Settings\OptionBox;
use ThemePlate\Settings\OptionHelpers;
use WP_UnitTestCase;

class OptionBoxTest extends WP_UnitTestCase {
	private OptionBox $option_box;

	public function setUp(): void {
		parent::setUp();

		$this->option_box = new OptionBox( 'Test' );
	}

	public function test_firing_create_actually_add_hooks(): void {
		$pages = array( 'page1', 'page2' );

		foreach ( $pages as $page ) {
			$this->option_box->location( $page );
		}

		$this->option_box->create();

		foreach ( $pages as $page ) {
			$this->assertSame( 10, has_filter( 'sanitize_option_' . $page, array( OptionHelpers::class, 'sanitize' ) ) );
			$this->assertSame( 10, has_action( 'themeplate_page_' . $page . '_load', array( FormHelper::class, 'enqueue_assets' ) ) );
			$this->assertSame( 10, has_action( 'themeplate_settings_' . $page . '_normal', array( $this->option_box, 'layout_postbox' ) ) );
			$this->assertSame( 10, has_action( 'themeplate_setting_' . $page . '_schema', array( $this->option_box, 'build_schema' ) ) );
		}
	}

	public function test_create_before_init_registers_the_setting_on_init(): void {
		global $wp_actions;

		$page     = 'early_page';
		$callback = array( $this->option_box, 'register_setting' );
		$did_init = did_action( 'init' );

		unset( $wp_actions['init'] );

		try {
			$this->option_box->location( $page );
			$this->option_box->create();

			$this->assertSame( 10, has_action( 'init', $callback ) );
			$this->assertArrayNotHasKey( $page, get_registered_settings() );

			do_action( 'init' );
			$this->assertArrayHasKey( $page, get_registered_settings() );
		} finally {
			$wp_actions['init'] = $did_init; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			remove_action( 'init', $callback );
			unregister_setting( $page, $page );
		}
	}

	public function test_create_after_init_registers_the_setting_now(): void {
		$page     = 'late_page';
		$callback = array( $this->option_box, 'register_setting' );

		$this->assertGreaterThan( 0, did_action( 'init' ) );

		try {
			$this->option_box->location( $page );
			$this->option_box->create();

			$this->assertFalse( has_action( 'init', $callback ) );
			$this->assertArrayHasKey( $page, get_registered_settings() );
		} finally {
			unregister_setting( $page, $page );
		}
	}

	public function test_saved_zero_is_kept_and_rendered(): void {
		$page = 'zero_page';

		$this->option_box->location( $page );
		$this->option_box->fields(
			array(
				'count' => array(
					'type'    => 'number',
					'default' => '5',
				),
			),
		);
		$this->option_box->create();

		update_option( $page, array( 'count' => '0' ) );
		$this->assertSame( array( 'count' => '0' ), get_option( $page ) );

		ob_start();
		$this->option_box->layout_postbox( $page );
		$output = (string) ob_get_clean();

		$this->assertMatchesRegularExpression( '/<input\s+type="number"\s+name="zero_page\[count\]"[^>]*\svalue="0"/', $output );
	}

	public function test_each_page_shows_its_own_values(): void {
		$pages = array( 'first_page', 'second_page' );

		foreach ( $pages as $page ) {
			$this->option_box->location( $page );
			update_option( $page, array( 'name' => $page . '-value' ) );
		}

		$this->option_box->fields( array( 'name' => array( 'type' => 'text' ) ) );

		foreach ( $pages as $page ) {
			ob_start();
			$this->option_box->layout_postbox( $page );
			$output = (string) ob_get_clean();

			$this->assertMatchesRegularExpression( '/name="' . $page . '\[name\]"[^>]*\svalue="' . $page . '-value"/', $output );
		}
	}

	public function test_saving_blank_structured_fields_stores_defaults(): void {
		$page = 'blank_page';
		$link = array(
			'url'    => 'https://example.com',
			'text'   => 'Example',
			'target' => '_blank',
		);

		$this->option_box->location( $page );
		$this->option_box->fields(
			array(
				'link' => array(
					'type'    => 'link',
					'default' => $link,
				),
				'rows' => array(
					'type'       => 'text',
					'repeatable' => true,
					'default'    => 'row',
				),
			),
		);
		$this->option_box->create();

		update_option(
			$page,
			array(
				'link' => array(
					'url'    => '',
					'text'   => '',
					'target' => '',
				),
				'rows' => array( 'i-x' => '' ),
			)
		);

		$this->assertSame(
			array(
				'link' => $link,
				'rows' => array( 'row' ),
			),
			get_option( $page )
		);
	}

	public function test_get_config(): void {
		$config = $this->option_box->get_config();

		$this->assertSame( array(), $config->get_fields() );

		$this->option_box->fields(
			array(
				'test1' => array( 'type' => 'color' ),
				'test2' => array( 'type' => 'editor' ),
				'test3' => array( 'type' => 'link' ),
				'test4' => array( 'type' => 'select' ),
			),
		);

		$config = $this->option_box->get_config();
		$fields = $config->get_fields();

		$this->assertSame( 4, count( $fields ) );
		$this->assertInstanceOf( ColorField::class, $fields['test1'] );
		$this->assertInstanceOf( EditorField::class, $fields['test2'] );
		$this->assertInstanceOf( LinkField::class, $fields['test3'] );
		$this->assertInstanceOf( SelectField::class, $fields['test4'] );
	}
}
