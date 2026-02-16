<?php
/**
 * Meta boxes for franchise location fields.
 *
 * @package Franchise_Location_Manager
 */

namespace FLM;

defined( 'ABSPATH' ) || exit;

/**
 * Custom meta boxes for franchise location fields.
 *
 * Fields: seo_title, meta_description, address, city, state, zip, phone, hours, services, latitude, longitude.
 */
class Meta_Boxes {

	const NONCE_ACTION = 'flm_save_location_meta';
	const NONCE_FIELD  = '_flm_nonce';

	/**
	 * All meta keys managed by this plugin, keyed by field name.
	 */
	const FIELDS = [
		'seo_title'        => [
			'label' => 'SEO Title',
			'type'  => 'text',
		],
		'meta_description' => [
			'label' => 'Meta Description',
			'type'  => 'textarea',
		],
		'address'          => [
			'label' => 'Street Address',
			'type'  => 'text',
		],
		'city'             => [
			'label' => 'City',
			'type'  => 'text',
		],
		'state'            => [
			'label' => 'State',
			'type'  => 'text',
		],
		'zip'              => [
			'label' => 'Zip Code',
			'type'  => 'text',
		],
		'phone'            => [
			'label' => 'Phone',
			'type'  => 'text',
		],
		'hours'            => [
			'label' => 'Business Hours',
			'type'  => 'wysiwyg',
		],
		'services'         => [
			'label' => 'Services',
			'type'  => 'wysiwyg',
		],
		'latitude'         => [
			'label' => 'Latitude',
			'type'  => 'text',
		],
		'longitude'        => [
			'label' => 'Longitude',
			'type'  => 'text',
		],
	];

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_box' ] );
		add_action( 'save_post_franchise_location', [ __CLASS__, 'save' ] );
	}

	/**
	 * Register the Location Details meta box.
	 *
	 * @return void
	 */
	public static function add_meta_box(): void {
		\add_meta_box(
			'flm_location_details',
			__( 'Location Details', 'franchise-location-manager' ),
			[ __CLASS__, 'render' ],
			'franchise_location',
			'normal',
			'high'
		);
	}

	/**
	 * Render the meta box form.
	 *
	 * @param \WP_Post $post The current post object.
	 * @return void
	 */
	public static function render( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		echo '<table class="form-table"><tbody>';

		foreach ( self::FIELDS as $key => $field ) {
			$meta_key = '_flm_' . $key;
			$value    = get_post_meta( $post->ID, $meta_key, true );

			echo '<tr>';
			echo '<th><label for="flm_' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label></th>';
			echo '<td>';

			if ( 'wysiwyg' === $field['type'] ) {
				echo '</td></tr><tr><th>' . esc_html( $field['label'] ) . '</th><td>';
				wp_editor(
					$value,
					'flm_' . $key,
					[
						'textarea_name' => 'flm_' . $key,
						'media_buttons' => false,
						'textarea_rows' => 8,
						'teeny'         => true,
						'quicktags'     => true,
					]
				);
			} elseif ( 'textarea' === $field['type'] ) {
				printf(
					'<textarea id="flm_%1$s" name="flm_%1$s" rows="4" class="large-text">%2$s</textarea>',
					esc_attr( $key ),
					esc_textarea( $value )
				);
			} else {
				printf(
					'<input type="text" id="flm_%1$s" name="flm_%1$s" value="%2$s" class="regular-text" />',
					esc_attr( $key ),
					esc_attr( $value )
				);
			}

			echo '</td></tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Save meta box data with full security checks.
	 *
	 * @param int $post_id The post ID being saved.
	 * @return void
	 */
	public static function save( int $post_id ): void {
		// Verify nonce.
		if ( ! isset( $_POST[ self::NONCE_FIELD ] )
			|| ! wp_verify_nonce( $_POST[ self::NONCE_FIELD ], self::NONCE_ACTION ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		) {
			return;
		}

		// Check capability.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Skip autosaves.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		foreach ( self::FIELDS as $key => $field ) {
			$input_key = 'flm_' . $key;
			$meta_key  = '_flm_' . $key;

			if ( ! isset( $_POST[ $input_key ] ) ) {
				continue;
			}

			// WYSIWYG fields contain HTML — sanitize with wp_kses_post.
			if ( 'wysiwyg' === $field['type'] ) {
				$value = wp_kses_post( wp_unslash( $_POST[ $input_key ] ) );
			} else {
				$value = self::sanitize_field( $key, sanitize_text_field( wp_unslash( $_POST[ $input_key ] ) ) );
			}

			update_post_meta( $post_id, $meta_key, $value );
		}
	}

	/**
	 * Field-specific sanitization.
	 *
	 * @param string $key The field key.
	 * @param string $raw The raw input value.
	 * @return string
	 */
	private static function sanitize_field( string $key, string $raw ): string {
		switch ( $key ) {
			case 'latitude':
				$val = (float) $raw;
				return ( $val >= -90 && $val <= 90 ) ? (string) $val : '';

			case 'longitude':
				$val = (float) $raw;
				return ( $val >= -180 && $val <= 180 ) ? (string) $val : '';

			case 'phone':
				// Strip everything but digits, spaces, dashes, parens, and plus.
				return preg_replace( '/[^\d\s\-\(\)\+]/', '', $raw );

			case 'zip':
				return preg_replace( '/[^\d\-]/', '', $raw );

			case 'meta_description':
				return sanitize_textarea_field( $raw );

			default:
				return sanitize_text_field( $raw );
		}
	}
}
