<?php
/**
 * Shortcode for rendering franchise locations on a map.
 *
 * @package Franchise_Location_Manager
 */

namespace FLM;

defined( 'ABSPATH' ) || exit;

/**
 * [location_map] shortcode — renders franchise locations on a Leaflet.js map.
 *
 * Usage:
 *   [location_map]                          — all locations
 *   [location_map zip="90210" radius="50"]  — within 50 miles of 90210
 *   [location_map height="500px"]           — custom map height
 */
class Shortcode {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_shortcode( 'location_map', [ __CLASS__, 'render' ] );
	}

	/**
	 * Render the shortcode output.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render( $atts ): string {
		$atts = shortcode_atts(
			[
				'zip'    => '',
				'radius' => 25,
				'height' => '450px',
			],
			$atts,
			'location_map'
		);

		self::enqueue_assets();

		$map_id = 'flm-map-' . wp_unique_id();

		// Build the REST API URL for the JS to fetch.
		$api_url = rest_url( 'franchise/v1/locations' );
		$params  = [];

		if ( ! empty( $atts['zip'] ) ) {
			$params['zip']    = sanitize_text_field( $atts['zip'] );
			$params['radius'] = absint( $atts['radius'] );
		}

		// Pass a nonce so the front-end request carries cookie auth if needed.
		wp_localize_script(
			'flm-location-map',
			'flmMapData_' . $map_id,
			[
				'apiUrl' => esc_url_raw( $api_url ),
				'params' => $params,
				'nonce'  => wp_create_nonce( 'wp_rest' ),
				'mapId'  => $map_id,
			]
		);

		// Also push to a global array so the JS can initialize multiple maps.
		wp_add_inline_script(
			'flm-location-map',
			sprintf(
				'window.flmMaps = window.flmMaps || []; window.flmMaps.push(%s);',
				wp_json_encode(
					[
						'apiUrl' => esc_url_raw( $api_url ),
						'params' => $params,
						'nonce'  => wp_create_nonce( 'wp_rest' ),
						'mapId'  => $map_id,
					]
				)
			),
			'before'
		);

		return sprintf(
			'<div id="%s" class="flm-location-map" style="height:%s;width:100%%;"></div>',
			esc_attr( $map_id ),
			esc_attr( $atts['height'] )
		);
	}

	/**
	 * Enqueue Leaflet + our map script (once per page load).
	 *
	 * @return void
	 */
	private static function enqueue_assets(): void {
		if ( wp_script_is( 'flm-location-map', 'enqueued' ) ) {
			return;
		}

		// Leaflet CSS & JS from CDN.
		wp_enqueue_style(
			'leaflet',
			'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
			[],
			'1.9.4'
		);

		wp_enqueue_script(
			'leaflet',
			'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
			[],
			'1.9.4',
			true
		);

		// Plugin CSS.
		wp_enqueue_style(
			'flm-location-map',
			FLM_PLUGIN_URL . 'assets/css/location-map.css',
			[ 'leaflet' ],
			FLM_VERSION
		);

		// Plugin JS.
		wp_enqueue_script(
			'flm-location-map',
			FLM_PLUGIN_URL . 'assets/js/location-map.js',
			[ 'leaflet' ],
			FLM_VERSION,
			true
		);
	}
}
