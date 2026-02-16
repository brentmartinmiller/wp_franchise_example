<?php
/**
 * Franchise Child theme functions.
 *
 * @package Franchise_Child
 */

/**
 * Theme setup: supports and navigation menus.
 *
 * @return void
 */
function franchise_child_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [
		'search-form',
		'comment-form',
		'comment-list',
		'gallery',
		'caption',
	] );

	register_nav_menus( [
		'primary' => __( 'Primary Menu', 'franchise-child' ),
		'footer'  => __( 'Footer Menu', 'franchise-child' ),
	] );
}
add_action( 'after_setup_theme', 'franchise_child_setup' );

/**
 * Enqueue styles and scripts.
 *
 * @return void
 */
function franchise_child_enqueue_styles() {
	// Bootstrap CSS.
	wp_enqueue_style(
		'bootstrap',
		'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css',
		[],
		'5.3.2'
	);

	// Bootstrap Icons.
	wp_enqueue_style(
		'bootstrap-icons',
		'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
		[],
		'1.11.3'
	);

	// Parent theme style.
	wp_enqueue_style(
		'twenty-twenty-five-style',
		get_template_directory_uri() . '/style.css',
		[ 'bootstrap' ],
		wp_get_theme( 'twentytwentyfive' )->get( 'Version' )
	);

	// Child theme style (compiled SCSS).
	wp_enqueue_style(
		'franchise-child-style',
		get_stylesheet_uri(),
		[ 'twenty-twenty-five-style' ],
		wp_get_theme()->get( 'Version' )
	);

	// Bootstrap JS Bundle.
	wp_enqueue_script(
		'bootstrap',
		'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js',
		[],
		'5.3.2',
		true
	);
}
add_action( 'wp_enqueue_scripts', 'franchise_child_enqueue_styles' );

/**
 * Register widget areas.
 *
 * @return void
 */
function franchise_child_widgets_init() {
	register_sidebar( [
		'name'          => __( 'Footer Contact', 'franchise-child' ),
		'id'            => 'footer-contact',
		'description'   => __( 'Contact information displayed in the footer.', 'franchise-child' ),
		'before_widget' => '<div class="footer-widget">',
		'after_widget'  => '</div>',
		'before_title'  => '<h6 class="mb-2">',
		'after_title'   => '</h6>',
	] );
}
add_action( 'widgets_init', 'franchise_child_widgets_init' );
