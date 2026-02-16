<?php
/**
 * Custom Post Type registration for franchise locations.
 *
 * @package Franchise_Location_Manager
 */

namespace FLM;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the franchise_location Custom Post Type.
 */
class CPT {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'init', [ __CLASS__, 'register_post_type' ] );
		add_filter( 'use_block_editor_for_post_type', [ __CLASS__, 'disable_gutenberg' ], 10, 2 );
	}

	/**
	 * Use the classic editor for franchise locations since this CPT
	 * is structured data entry, not block-based content.
	 *
	 * @param bool   $is_enabled Whether the block editor is enabled.
	 * @param string $post_type  The current post type.
	 * @return bool
	 */
	public static function disable_gutenberg( bool $is_enabled, string $post_type ): bool {
		if ( 'franchise_location' === $post_type ) {
			return false;
		}
		return $is_enabled;
	}

	/**
	 * Register the franchise_location post type.
	 *
	 * @return void
	 */
	public static function register_post_type(): void {
		$labels = [
			'name'               => __( 'Locations', 'franchise-location-manager' ),
			'singular_name'      => __( 'Location', 'franchise-location-manager' ),
			'add_new'            => __( 'Add New Location', 'franchise-location-manager' ),
			'add_new_item'       => __( 'Add New Location', 'franchise-location-manager' ),
			'edit_item'          => __( 'Edit Location', 'franchise-location-manager' ),
			'new_item'           => __( 'New Location', 'franchise-location-manager' ),
			'view_item'          => __( 'View Location', 'franchise-location-manager' ),
			'search_items'       => __( 'Search Locations', 'franchise-location-manager' ),
			'not_found'          => __( 'No locations found', 'franchise-location-manager' ),
			'not_found_in_trash' => __( 'No locations found in trash', 'franchise-location-manager' ),
			'menu_name'          => __( 'Franchise Locations', 'franchise-location-manager' ),
		];

		$args = [
			'labels'       => $labels,
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => [ 'slug' => 'locations' ],
			'show_in_rest' => true, // REST API access (used by our endpoints).
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-location',
			'supports'     => [ 'title', 'editor', 'thumbnail' ],
		];

		register_post_type( 'franchise_location', $args );
	}
}
