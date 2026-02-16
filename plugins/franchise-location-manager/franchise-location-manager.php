<?php
/**
 * Plugin Name: Franchise Location Manager
 * Description: Manages franchise locations with CPT, REST API, JSON-LD schema, and interactive maps.
 * Version:     1.0.0
 * Author:      Brent Miller
 * Text Domain: franchise-location-manager
 * Requires PHP: 7.4
 *
 * @package Franchise_Location_Manager
 */

defined( 'ABSPATH' ) || exit;

define( 'FLM_VERSION', '1.0.0' );
define( 'FLM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once FLM_PLUGIN_DIR . 'includes/class-cpt.php';
require_once FLM_PLUGIN_DIR . 'includes/class-meta-boxes.php';
require_once FLM_PLUGIN_DIR . 'includes/class-schema.php';
require_once FLM_PLUGIN_DIR . 'includes/class-rest-api.php';
require_once FLM_PLUGIN_DIR . 'includes/class-shortcode.php';

/**
 * Bootstrap all plugin components.
 *
 * @return void
 */
function flm_init() {
	FLM\CPT::register();
	FLM\Meta_Boxes::register();
	FLM\Schema::register();
	FLM\REST_API::register();
	FLM\Shortcode::register();
}
add_action( 'plugins_loaded', 'flm_init' );

/**
 * Load the plugin's single template for franchise_location posts.
 * Themes can override by providing their own single-franchise_location.php.
 *
 * @param string $template The path to the current template.
 * @return string
 */
function flm_load_single_template( string $template ): string {
	if ( is_singular( 'franchise_location' ) ) {
		$theme_template = locate_template( 'single-franchise_location.php' );
		if ( $theme_template ) {
			return $theme_template;
		}
		$plugin_template = FLM_PLUGIN_DIR . 'templates/single-franchise_location.php';
		if ( file_exists( $plugin_template ) ) {
			return $plugin_template;
		}
	}
	return $template;
}
add_filter( 'single_template', 'flm_load_single_template' );

/**
 * Flush rewrite rules on activation so the CPT permalinks work immediately.
 *
 * @return void
 */
function flm_activate() {
	FLM\CPT::register_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'flm_activate' );

/**
 * Clean up rewrite rules on deactivation.
 *
 * @return void
 */
function flm_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'flm_deactivate' );
