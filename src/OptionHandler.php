<?php

/**
 * Setup options meta boxes
 *
 * @package ThemePlate
 * @since 0.1.0
 */

namespace ThemePlate\Settings;

use ThemePlate\Core\Field;
use ThemePlate\Core\Helper\MainHelper;
use ThemePlate\Core\StorageHandler;

class OptionHandler extends StorageHandler {

	public function get_value( Field $field, string $data_prefix, string $current_id ) {

		$value = parent::get_value( $field, $data_prefix, $current_id );

		if (
			$field->get_config( 'repeatable' ) &&
			(
				! is_array( $value ) ||
				! MainHelper::is_sequential( $value )
			)
		) {
			return array( $value );
		}

		return $value;

	}


	/**
	 * Options store every field of a page in one array, so `$single` does not apply.
	 */
	protected function read( string $key, string $current_id, bool $single ): mixed {

		return ( (array) get_option( $current_id, array() ) )[ $key ] ?? '';

	}

}
